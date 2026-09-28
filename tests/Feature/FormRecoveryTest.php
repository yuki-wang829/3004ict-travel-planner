<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Destination;
use App\Models\Tag;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_invalid_activity_restores_only_the_submitted_form(): void
    {
        $trip = Trip::factory()->create();
        $activity = Activity::factory()->for($trip)->create(['title' => 'Existing stop']);

        $this->actingAs($trip->user)->from(route('trips.show', $trip))
            ->post(route('activities.store', $trip), [
                '_form' => 'activity-new', 'title' => 'Unsaved new stop',
                'activity_date' => '2026-12-09', 'location' => 'New location',
                'notes' => 'Keep these notes', 'is_completed' => '1',
            ])->assertSessionHasErrors('activity_date');

        $response = $this->get(route('trips.show', $trip));
        $response->assertSee('value="Unsaved new stop"', false)
            ->assertSee('value="Existing stop"', false)
            ->assertSee('Keep these notes');
        $this->assertSame(1, substr_count($response->getContent(), 'value="Unsaved new stop"'));
        $this->assertDatabaseCount('activities', 1);
        $this->assertSame('Existing stop', $activity->fresh()->title);
    }

    public function test_invalid_activity_edit_stays_open_and_keeps_input(): void
    {
        $activity = Activity::factory()->create(['title' => 'Original stop']);

        $this->actingAs($activity->trip->user)->from(route('trips.show', $activity->trip))
            ->put(route('activities.update', $activity), [
                '_form' => 'activity-'.$activity->id, 'title' => 'Unsaved edit',
                'activity_date' => '2026-12-09', 'is_completed' => '0',
            ])->assertSessionHasErrors('activity_date');

        $response = $this->get(route('trips.show', $activity->trip));
        $response->assertSee('value="Unsaved edit"', false)->assertSee('<details  open >', false);
        $this->assertSame(1, substr_count($response->getContent(), 'value="Unsaved edit"'));
        $this->assertSame('Original stop', $activity->fresh()->title);
    }

    public function test_invalid_destination_edit_does_not_overwrite_other_forms(): void
    {
        $destination = Destination::factory()->create(['city' => 'Tokyo']);
        Destination::factory()->create(['city' => 'Paris']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->from('/admin')
            ->put(route('admin.destinations.update', $destination), [
                '_form' => 'destination-'.$destination->id, 'city' => 'Unsaved city',
                'country' => '', 'description' => 'Keep description',
            ])->assertSessionHasErrors('country');

        $response = $this->get('/admin');
        $response->assertSee('value="Unsaved city"', false)->assertSee('value="Paris"', false)
            ->assertSee('Keep description')->assertSee('<details class="mt-2"  open >', false);
        $this->assertSame(1, substr_count($response->getContent(), 'value="Unsaved city"'));
        $this->assertSame('Tokyo', $destination->fresh()->city);
    }

    public function test_duplicate_new_tag_keeps_the_name_in_the_create_form(): void
    {
        Tag::factory()->create(['name' => 'Culture']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->from('/admin')
            ->post(route('admin.tags.store'), ['_form' => 'tag-new', 'name' => 'Culture'])
            ->assertSessionHasErrors('name');

        $this->get('/admin')->assertSee('name="name" value="Culture" required', false);
        $this->assertDatabaseCount('tags', 1);
    }

    public function test_invalid_tag_type_returns_to_a_usable_trip_form(): void
    {
        $trip = Trip::factory()->create();
        $tag = Tag::factory()->create(['name' => 'Culture']);
        $trip->tags()->attach($tag);

        $this->actingAs($trip->user)->from(route('trips.edit', $trip))
            ->put(route('trips.update', $trip), [
                'title' => 'Unsaved trip title', 'destination_id' => $trip->destination_id,
                'start_date' => '2026-12-10', 'end_date' => '2026-12-20',
                'status' => 'planning', 'tags' => 'invalid-scalar',
            ])->assertSessionHasErrors('tags');

        $this->get(route('trips.edit', $trip))->assertOk()
            ->assertSee('Unsaved trip title')->assertSee('Culture');
        $this->assertSame($trip->title, $trip->fresh()->title);
        $this->assertDatabaseHas('trip_tag', ['trip_id' => $trip->id, 'tag_id' => $tag->id]);
    }
}
