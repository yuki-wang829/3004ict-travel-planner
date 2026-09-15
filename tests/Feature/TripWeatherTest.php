<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TripWeatherTest extends TestCase
{
    use RefreshDatabase;

    private function trip(): Trip
    {
        return Trip::factory()->for(Destination::factory()->create(['city' => 'Tokyo', 'country' => 'Japan']))->create();
    }

    private function forecast(): array
    {
        return ['timezone' => 'Asia/Tokyo', 'current' => ['temperature_2m' => 23, 'relative_humidity_2m' => 60, 'weather_code' => 2, 'wind_speed_10m' => 12, 'time' => '2026-09-16T10:00'], 'daily' => ['time' => ['2026-09-16', '2026-09-17', '2026-09-18', '2026-09-19', '2026-09-20'], 'weather_code' => [0, 1, 2, 3, 61], 'temperature_2m_min' => [18, 19, 20, 21, 22], 'temperature_2m_max' => [25, 26, 27, 28, 29]]];
    }

    private function location(): array
    {
        return ['results' => [['name' => 'Tokyo', 'country' => 'Japan', 'latitude' => 35.68, 'longitude' => 139.69]]];
    }

    public function test_owner_sees_real_provider_response_and_cache_avoids_repeated_calls(): void
    {
        Http::preventStrayRequests();
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::response($this->location()), 'api.open-meteo.com/*' => Http::response($this->forecast())]);
        $trip = $this->trip();
        $this->actingAs($trip->user)->get(route('trips.weather', $trip))->assertOk()->assertSee('23 °C')->assertSee('Partly cloudy')->assertSee('2026-09-20')->assertSee('Open-Meteo');
        $this->get(route('trips.weather', $trip))->assertOk();
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'api.open-meteo.com/v1/forecast') && $request['latitude'] == 35.68 && $request['forecast_days'] == 5);
    }

    public function test_other_user_is_blocked_before_api_call(): void
    {
        Http::preventStrayRequests();
        Http::fake();
        $trip = $this->trip();
        $this->actingAs(User::factory()->create())->get(route('trips.weather', $trip))->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_guest_requires_login(): void
    {
        Http::preventStrayRequests();
        Http::fake();
        $trip = $this->trip();
        $this->get(route('trips.weather', $trip))->assertRedirect('/login');
        Http::assertNothingSent();
    }

    public function test_provider_connection_failure_is_graceful(): void
    {
        Http::preventStrayRequests();
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::failedConnection()]);
        $trip = $this->trip();
        $this->actingAs($trip->user)->get(route('trips.weather', $trip))->assertOk()->assertSee('temporarily unavailable');
    }

    public function test_wrong_country_is_not_used(): void
    {
        Http::preventStrayRequests();
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::response(['results' => [['name' => 'Tokyo', 'country' => 'United States', 'latitude' => 1, 'longitude' => 2]]])]);
        $trip = $this->trip();
        $this->actingAs($trip->user)->get(route('trips.weather', $trip))->assertOk()->assertSee('temporarily unavailable');
        Http::assertSentCount(1);
    }

    public function test_forecast_server_error_is_graceful(): void
    {
        Http::preventStrayRequests();
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::response($this->location()), 'api.open-meteo.com/*' => Http::response([], 503)]);
        $trip = $this->trip();
        $this->actingAs($trip->user)->get(route('trips.weather', $trip))->assertOk()->assertSee('temporarily unavailable');
    }

    public function test_incomplete_weather_data_is_not_displayed_as_zero(): void
    {
        Http::preventStrayRequests();
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::response($this->location()), 'api.open-meteo.com/*' => Http::response(['current' => [], 'daily' => []])]);
        $trip = $this->trip();
        $this->actingAs($trip->user)->get(route('trips.weather', $trip))->assertOk()->assertSee('temporarily unavailable')->assertDontSee('0 °C');
    }
}
