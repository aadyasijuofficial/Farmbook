<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WeatherService
{
    /**
     * Get current weather for a location name (e.g. a city/town).
     * Uses Open-Meteo, which is free and does not require an API key.
     *
     * Returns null if the location could not be resolved or the
     * weather could not be fetched, so the dashboard can fail quietly.
     */
    public function getCurrentWeatherForLocation(string $location): ?array
    {
        // Cache for 30 minutes per location so we don't hit the API
        // on every single dashboard page load.
        $cacheKey = 'weather:' . strtolower(trim($location));

        return Cache::remember($cacheKey, now()->addMinutes(30), function () use ($location) {
            $coords = $this->geocode($location);

            if (! $coords) {
                return null;
            }

            return $this->fetchWeather($coords['latitude'], $coords['longitude'], $coords['name']);
        });
    }

    /**
     * Turn a place name into latitude/longitude using Open-Meteo's
     * free geocoding endpoint.
     */
    private function geocode(string $location): ?array
    {
        try {
            $response = Http::timeout(5)->get('https://geocoding-api.open-meteo.com/v1/search', [
                'name' => $location,
                'count' => 1,
            ]);

                if (! $response->successful() || empty($response->json('results'))) {
            Log::warning('Weather geocoding returned no results for location: ' . $location, [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;
        }

            $result = $response->json('results')[0];

            return [
                'latitude' => $result['latitude'],
                'longitude' => $result['longitude'],
                'name' => $result['name'] ?? $location,
            ];
        } catch (\Throwable $e) {
            Log::warning('Weather geocoding failed: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Fetch current weather for a set of coordinates.
     */
    private function fetchWeather(float $latitude, float $longitude, string $name): ?array
    {
        try {
            $response = Http::timeout(5)->get('https://api.open-meteo.com/v1/forecast', [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'current_weather' => true,
            ]);

                    if (! $response->successful() || ! $response->json('current_weather')) {
                Log::warning('Weather forecast fetch returned no current_weather data', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return null;
            }
            $current = $response->json('current_weather');

            return [
                'location_name' => $name,
                'temperature_c' => $current['temperature'],
                'windspeed_kmh' => $current['windspeed'],
                'description' => $this->describeWeatherCode($current['weathercode']),
                'icon' => $this->iconForWeatherCode($current['weathercode']),
            ];
        } catch (\Throwable $e) {
            Log::warning('Weather fetch failed: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Open-Meteo returns a numeric WMO weather code; translate the
     * common ones into a short human-readable description.
     */
    private function describeWeatherCode(int $code): string
    {
        return match (true) {
            $code === 0 => 'Clear sky',
            in_array($code, [1, 2, 3]) => 'Partly cloudy',
            in_array($code, [45, 48]) => 'Foggy',
            in_array($code, [51, 53, 55, 56, 57]) => 'Drizzle',
            in_array($code, [61, 63, 65, 66, 67]) => 'Rain',
            in_array($code, [71, 73, 75, 77]) => 'Snow',
            in_array($code, [80, 81, 82]) => 'Rain showers',
            in_array($code, [85, 86]) => 'Snow showers',
            in_array($code, [95, 96, 99]) => 'Thunderstorm',
            default => 'Unknown',
        };
    }

    /**
     * A Font Awesome icon class to match the weather condition,
     * so it fits the AdminLTE theme already used across the app.
     */
    private function iconForWeatherCode(int $code): string
    {
        return match (true) {
            $code === 0 => 'fa-sun',
            in_array($code, [1, 2, 3]) => 'fa-cloud-sun',
            in_array($code, [45, 48]) => 'fa-smog',
            in_array($code, [51, 53, 55, 56, 57, 61, 63, 65, 66, 67, 80, 81, 82]) => 'fa-cloud-rain',
            in_array($code, [71, 73, 75, 77, 85, 86]) => 'fa-snowflake',
            in_array($code, [95, 96, 99]) => 'fa-bolt',
            default => 'fa-cloud',
        };
    }
}