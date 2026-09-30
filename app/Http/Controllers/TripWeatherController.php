<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Trip;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TripWeatherController extends Controller
{
    public function __invoke(Trip $trip): View
    {
        Gate::authorize('view', $trip);
        $destination = $trip->destination;
        $key = 'weather:'.hash('sha256', $destination->city.'|'.$destination->country);
        $weather = Cache::remember($key, now()->addMinutes(10), fn () => $this->forecast($destination));

        return view('trips.weather', compact('weather'));
    }

    /**
     * Match both city and country to avoid namesakes; provider failure must not prevent trip planning.
     */
    private function forecast(Destination $destination): ?array
    {
        try {
            $locationResponse = Http::connectTimeout(3)->timeout(5)->get('https://geocoding-api.open-meteo.com/v1/search', [
                'name' => $destination->city, 'count' => 100, 'language' => 'en', 'format' => 'json',
            ]);
            if (! $locationResponse->successful()) {
                return null;
            }
            $locations = $locationResponse->json('results', []);
            if (! is_array($locations)) {
                return null;
            }
            $location = collect($locations)->first(function ($place) use ($destination): bool {
                return is_array($place)
                    && Str::lower(Str::ascii($place['country'] ?? '')) === Str::lower(Str::ascii($destination->country))
                    && Str::lower(Str::ascii($place['name'] ?? '')) === Str::lower(Str::ascii($destination->city));
            });
            if (! $location || ! is_numeric($location['latitude'] ?? null) || ! is_numeric($location['longitude'] ?? null)) {
                return null;
            }
            $response = Http::connectTimeout(3)->timeout(5)->get('https://api.open-meteo.com/v1/forecast', [
                'latitude' => $location['latitude'], 'longitude' => $location['longitude'],
                'current' => 'temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m',
                'daily' => 'weather_code,temperature_2m_max,temperature_2m_min',
                'forecast_days' => 5, 'timezone' => 'auto', 'temperature_unit' => 'celsius', 'wind_speed_unit' => 'kmh',
            ]);
            if (! $response->successful()) {
                return null;
            }
            $current = $response->json('current');
            $daily = $response->json('daily');
            if (! is_array($current) || ! is_array($daily) || ! is_string($current['time'] ?? null) || ! is_string($response->json('timezone'))) {
                return null;
            }
            foreach (['temperature_2m', 'relative_humidity_2m', 'weather_code', 'wind_speed_10m'] as $field) {
                if (! is_numeric($current[$field] ?? null)) {
                    return null;
                }
            }
            $days = [];
            for ($i = 0; $i < 5; $i++) {
                if (! is_string($daily['time'][$i] ?? null) || ! is_numeric($daily['temperature_2m_min'][$i] ?? null)
                    || ! is_numeric($daily['temperature_2m_max'][$i] ?? null) || ! is_numeric($daily['weather_code'][$i] ?? null)) {
                    return null;
                }
                $days[] = ['date' => $daily['time'][$i], 'low' => $daily['temperature_2m_min'][$i],
                    'high' => $daily['temperature_2m_max'][$i], 'description' => $this->description((int) $daily['weather_code'][$i])];
            }

            return ['temperature' => $current['temperature_2m'], 'humidity' => $current['relative_humidity_2m'],
                'wind' => $current['wind_speed_10m'], 'description' => $this->description((int) $current['weather_code']),
                'time' => str_replace('T', ' ', $current['time']), 'timezone' => $response->json('timezone'), 'days' => $days];
        } catch (ConnectionException $exception) {
            return null;
        }
    }

    private function description(int $code): string
    {
        return match ($code) {
            0 => 'Clear sky', 1 => 'Mainly clear', 2 => 'Partly cloudy', 3 => 'Overcast',
            45, 48 => 'Fog', 51, 53, 55 => 'Drizzle', 56, 57 => 'Freezing drizzle',
            61, 63, 65 => 'Rain', 66, 67 => 'Freezing rain', 71, 73, 75, 77 => 'Snow',
            80, 81, 82 => 'Rain showers', 85, 86 => 'Snow showers', 95, 96, 99 => 'Thunderstorm',
            default => 'Conditions unavailable',
        };
    }
}
