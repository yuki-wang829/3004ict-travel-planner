<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Destination;
use App\Models\Tag;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TripTest extends TestCase
{
    use RefreshDatabase;

    private function data(): array
    {
        return ['title' => 'Japan Holiday', 'destination_id' => Destination::factory()->create()->id, 'start_date' => '2026-12-10', 'end_date' => '2026-12-20', 'status' => 'planning', 'description' => 'Family holiday'];
    }

    public function test_guests_cannot_access_trips(): void
    {
        $this->get('/trips')->assertRedirect('/login');
    }

    public function test_owner_creates_trip_and_tag_links_without_accepting_forged_owner(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $tag = Tag::factory()->create();
        $this->actingAs($user)->post('/trips', array_merge($this->data(), ['user_id' => $other->id, 'tags' => [$tag->id]]))->assertSessionHasNoErrors()->assertRedirect();
        $trip = Trip::sole();
        $this->assertSame($user->id, $trip->user_id);
        $this->assertDatabaseHas('trip_tag', ['trip_id' => $trip->id, 'tag_id' => $tag->id]);
    }

    public function test_owner_can_read_trip_and_name_is_displayed(): void
    {
        $trip = Trip::factory()->create(['title' => '<script>evil()</script>']);
        $this->actingAs($trip->user)->get(route('trips.show', $trip))->assertOk()->assertSee($trip->user->name)->assertSee('&lt;script&gt;', false)->assertDontSee('<script>evil()</script>', false);
    }

    public function test_owner_updates_trip(): void
    {
        $trip = Trip::factory()->create();
        $this->actingAs($trip->user)->put(route('trips.update', $trip), array_merge($this->data(), ['title' => 'Updated holiday']))->assertSessionHasNoErrors()->assertRedirect(route('trips.show', $trip));
        $this->assertSame('Updated holiday', $trip->fresh()->title);
    }

    public function test_owner_deletes_trip_with_children_and_cover(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('trip-covers/test.png', 'test');
        $trip = Trip::factory()->create(['cover_image' => 'trip-covers/test.png']);
        $activity = Activity::factory()->for($trip)->create();
        $tag = Tag::factory()->create();
        $trip->tags()->attach($tag);
        $this->actingAs($trip->user)->delete(route('trips.destroy', $trip))->assertRedirect(route('trips.index'));
        $this->assertModelMissing($trip);
        $this->assertModelMissing($activity);
        $this->assertDatabaseCount('trip_tag', 0);
        Storage::disk('local')->assertMissing('trip-covers/test.png');
    }

    public static function privateRoutes(): array
    {
        return [['GET', '/trips/%d'], ['GET', '/trips/%d/edit'], ['GET', '/trips/%d/cover'], ['PUT', '/trips/%d'], ['DELETE', '/trips/%d']];
    }

    #[DataProvider('privateRoutes')]
    public function test_other_users_cannot_access_private_trip(string $method, string $path): void
    {
        $trip = Trip::factory()->create();
        $user = User::factory()->create();
        $this->actingAs($user)->call($method, sprintf($path, $trip->id), $this->data())->assertNotFound();
        $this->assertModelExists($trip);
    }

    public static function invalidFields(): array
    {
        return [
            ['title', ''], ['title', str_repeat('a', 151)], ['destination_id', 999], ['destination_id', 'abc'], ['start_date', 'tomorrow'], ['end_date', '2026-12-01'], ['status', 'admin'], ['description', str_repeat('x', 5001)], ['tags', [999]], ['tags', 'bad'],
        ];
    }

    #[DataProvider('invalidFields')]
    public function test_invalid_trip_is_rejected(string $field, mixed $value): void
    {
        $this->actingAs(User::factory()->create())->post('/trips', array_replace($this->data(), [$field => $value]))->assertSessionHasErrors($field === 'tags' && is_array($value) ? 'tags.0' : $field);
        $this->assertDatabaseCount('trips', 0);
    }

    public function test_cover_upload_is_stored_and_served_to_owner(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user)->post('/trips', array_merge($this->data(), ['cover_image' => UploadedFile::fake()->image('cover.png')]))->assertSessionHasNoErrors();
        $trip = Trip::sole();
        Storage::disk('local')->assertExists($trip->cover_image);
        $this->get(route('trips.cover', $trip))->assertOk()->assertHeader('content-type', 'image/png');
    }

    public function test_invalid_upload_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())->post('/trips', array_merge($this->data(), ['cover_image' => UploadedFile::fake()->create('document.pdf', 20, 'application/pdf')]))->assertSessionHasErrors('cover_image');
        $this->assertDatabaseCount('trips', 0);
    }

    public function test_oversize_upload_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())->post('/trips', array_merge($this->data(), ['cover_image' => UploadedFile::fake()->image('large.png')->size(2049)]))->assertSessionHasErrors('cover_image');
        $this->assertDatabaseCount('trips', 0);
    }

    public function test_search_and_pagination_keep_filters_and_exclude_other_users(): void
    {
        $user = User::factory()->create();
        Trip::factory()->count(7)->for($user)->create(['title' => 'Tokyo holiday', 'status' => 'upcoming']);
        Trip::factory()->create(['title' => 'Tokyo secret', 'status' => 'upcoming']);
        Trip::factory()->for($user)->create(['title' => 'Unrelated']);
        $this->actingAs($user)->get('/trips?q=Tokyo&status=upcoming&sort=oldest')->assertOk()->assertDontSee('Tokyo secret')->assertDontSee('Unrelated')->assertSee('q=Tokyo', false)->assertViewHas('trips', fn ($trips) => $trips->total() === 7 && $trips->count() === 6);
    }

    public function test_trip_dates_cannot_exclude_existing_activity(): void
    {
        $trip = Trip::factory()->create();
        Activity::factory()->for($trip)->create();
        $this->actingAs($trip->user)->put(route('trips.update', $trip), array_merge($this->data(), ['start_date' => '2026-12-12']))->assertSessionHasErrors('start_date');
        $this->assertSame('2026-12-10', $trip->fresh()->start_date->format('Y-m-d'));
    }

    public function test_zero_search_term_filters_results_instead_of_showing_all_trips(): void
    {
        $user = User::factory()->create();
        $destination = Destination::factory()->create(['city' => 'Tokyo', 'country' => 'Japan']);
        Trip::factory()->for($user)->for($destination)->create(['title' => 'Route 0 holiday']);
        Trip::factory()->for($user)->for($destination)->create(['title' => 'Unrelated holiday']);

        $this->actingAs($user)->get('/trips?q=0')
            ->assertOk()
            ->assertSee('Route 0 holiday')
            ->assertDontSee('Unrelated holiday')
            ->assertViewHas('trips', fn ($trips) => $trips->total() === 1);
    }
}
