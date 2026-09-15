<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Destination;
use App\Models\Tag;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TravelFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function activityData(): array
    {
        return ['title' => 'Visit Tokyo Tower', 'activity_date' => '2026-12-11', 'activity_time' => '10:30', 'location' => 'Tokyo', 'notes' => 'Book tickets', 'is_completed' => false];
    }

    public function test_owner_adds_activity_to_trip(): void
    {
        $trip = Trip::factory()->create();
        $this->actingAs($trip->user)->post(route('activities.store', $trip), $this->activityData())->assertSessionHasNoErrors()->assertRedirect(route('trips.show', $trip));
        $this->assertDatabaseHas('activities', ['trip_id' => $trip->id, 'title' => 'Visit Tokyo Tower']);
    }

    public function test_owner_updates_activity(): void
    {
        $activity = Activity::factory()->create();
        $this->actingAs($activity->trip->user)->put(route('activities.update', $activity), $this->activityData())->assertSessionHasNoErrors();
        $this->assertSame('Visit Tokyo Tower', $activity->fresh()->title);
    }

    public function test_owner_deletes_activity(): void
    {
        $activity = Activity::factory()->create();
        $this->actingAs($activity->trip->user)->delete(route('activities.destroy', $activity))->assertRedirect();
        $this->assertModelMissing($activity);
    }

    public function test_async_completion_changes_database_and_returns_saved_state(): void
    {
        $activity = Activity::factory()->create();
        $this->actingAs($activity->trip->user)->patchJson(route('activities.completion', $activity), ['is_completed' => true])->assertOk()->assertExactJson(['is_completed' => true]);
        $this->assertTrue($activity->fresh()->is_completed);
    }

    public function test_async_completion_rejects_invalid_boolean(): void
    {
        $activity = Activity::factory()->create();
        $this->actingAs($activity->trip->user)->patchJson(route('activities.completion', $activity), ['is_completed' => 'maybe'])->assertUnprocessable()->assertJsonValidationErrors('is_completed');
        $this->assertFalse($activity->fresh()->is_completed);
    }

    public function test_other_user_cannot_add_activity(): void
    {
        $trip = Trip::factory()->create();
        $this->actingAs(User::factory()->create())->post(route('activities.store', $trip), $this->activityData())->assertNotFound();
        $this->assertDatabaseCount('activities', 0);
    }

    public static function activityRoutes(): array
    {
        return [['PUT', 'activities.update'], ['DELETE', 'activities.destroy'], ['PATCH', 'activities.completion']];
    }

    #[DataProvider('activityRoutes')]
    public function test_other_user_cannot_modify_activity(string $method, string $route): void
    {
        $activity = Activity::factory()->create();
        $this->actingAs(User::factory()->create())->call($method, route($route, $activity), $this->activityData())->assertNotFound();
        $this->assertModelExists($activity);
        $this->assertFalse($activity->fresh()->is_completed);
    }

    public static function badActivities(): array
    {
        return [['title', ''], ['title', str_repeat('a', 151)], ['activity_date', 'bad'], ['activity_date', '2026-12-09'], ['activity_date', '2026-12-21'], ['activity_time', '25:70'], ['location', str_repeat('a', 201)], ['notes', str_repeat('a', 2001)], ['is_completed', 'nope']];
    }

    #[DataProvider('badActivities')]
    public function test_invalid_activity_is_rejected(string $field, mixed $value): void
    {
        $trip = Trip::factory()->create();
        $this->actingAs($trip->user)->post(route('activities.store', $trip), array_replace($this->activityData(), [$field => $value]))->assertSessionHasErrors($field);
        $this->assertDatabaseCount('activities', 0);
    }

    public function test_regular_user_cannot_open_admin_area_or_create_destination(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->post(route('admin.destinations.store'), ['city' => 'Rome', 'country' => 'Italy'])->assertForbidden();
        $this->assertDatabaseCount('destinations', 0);
    }

    public function test_admin_can_create_destination_and_tag_for_trip_forms(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.destinations.store'), ['city' => 'Rome', 'country' => 'Italy'])->assertSessionHasNoErrors();
        $this->post(route('admin.tags.store'), ['name' => 'Art'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('destinations', ['city' => 'Rome']);
        $this->assertDatabaseHas('tags', ['name' => 'Art']);
        $this->get('/trips/create')->assertSee('Rome')->assertSee('Art');
    }

    public function test_admin_updates_reference_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $destination = Destination::factory()->create();
        $tag = Tag::factory()->create();
        $this->actingAs($admin)->put(route('admin.destinations.update', $destination), ['city' => 'Osaka', 'country' => 'Japan'])->assertSessionHasNoErrors();
        $this->put(route('admin.tags.update', $tag), ['name' => 'Hiking'])->assertSessionHasNoErrors();
        $this->assertSame('Osaka', $destination->fresh()->city);
        $this->assertSame('Hiking', $tag->fresh()->name);
    }

    public function test_used_reference_data_cannot_be_deleted(): void
    {
        $trip = Trip::factory()->create();
        $tag = Tag::factory()->create();
        $trip->tags()->attach($tag);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->delete(route('admin.destinations.destroy', $trip->destination))->assertSessionHasErrors('destination');
        $this->delete(route('admin.tags.destroy', $tag))->assertSessionHasErrors('tag');
        $this->assertModelExists($trip->destination);
        $this->assertModelExists($tag);
    }

    public function test_admin_can_delete_unused_reference_data(): void
    {
        $destination = Destination::factory()->create();
        $tag = Tag::factory()->create();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->delete(route('admin.destinations.destroy', $destination))->assertSessionHasNoErrors();
        $this->delete(route('admin.tags.destroy', $tag))->assertSessionHasNoErrors();
        $this->assertModelMissing($destination);
        $this->assertModelMissing($tag);
    }

    public function test_registration_cannot_assign_admin_role(): void
    {
        $this->post('/register', ['name' => 'Normal user', 'email' => 'normal@example.com', 'password' => 'Password123!', 'password_confirmation' => 'Password123!', 'role' => 'admin'])->assertSessionHasNoErrors();
        $this->assertSame('user', User::sole()->role);
    }

    public function test_dashboard_counts_only_owners_trips(): void
    {
        $user = User::factory()->create();
        Trip::factory()->for($user)->create(['status' => 'completed']);
        Trip::factory()->create(['status' => 'completed']);
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertViewHas('total',1)->assertViewHas('visited',1);
    }
}
