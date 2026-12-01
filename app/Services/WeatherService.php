<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Current weather via Open-Meteo (keyless). Every failure mode — timeout,
 * HTTP error, empty payload — returns null so shipment tracking keeps working.
 */
class WeatherService
{
    public function current(?float $latitude, ?float $longitude): ?array
    {
        if (! config('cargotrace.weather.enabled') || $latitude === null || $longitude === null) {
            return null;
        }

        $cacheKey = 'weather:'.round($latitude, 2).','.round($longitude, 2);

        return Cache::remember(
            $cacheKey,
            now()->addMinutes((int) config('cargotrace.weather.cache_minutes', 10)),
            function () use ($latitude, $longitude) {
                try {
                    $response = Http::timeout(config('cargotrace.weather.timeout'))
                        ->acceptJson()
                        ->get(rtrim(config('cargotrace.weather.base_url'), '/').'/forecast', [
                            'latitude' => $latitude,
                            'longitude' => $longitude,
                            'current' => 'temperature_2m,relative_humidity_2m,wind_speed_10m,precipitation,weather_code',
                            'timezone' => 'UTC',
                        ]);

                    if (! $response->successful()) {
                        Log::warning('Weather request failed', ['status' => $response->status()]);

                        return null;
                    }

                    $current = $response->json('current');

                    if (! is_array($current) || ! isset($current['temperature_2m'])) {
                        return null;
                    }

                    $code = (int) ($current['weather_code'] ?? 0);

                    return [
                        'temperature_c' => round((float) $current['temperature_2m'], 1),
                        'humidity_percent' => $current['relative_humidity_2m'] ?? null,
                        'wind_kph' => isset($current['wind_speed_10m']) ? round((float) $current['wind_speed_10m'], 1) : null,
                        'precipitation_mm' => $current['precipitation'] ?? null,
                        'weather_code' => $code,
                        'condition' => $this->condition($code),
                        'icon' => $this->icon($code),
                        'observed_at' => $current['time'] ?? null,
                        'provider' => 'Open-Meteo',
                    ];
                } catch (\Throwable $e) {
                    Log::warning('Weather request error', ['message' => $e->getMessage()]);

                    return null;
                }
            },
        );
    }

    /** WMO weather interpretation codes, condensed to operationally useful labels. */
    private function condition(int $code): string
    {
        return match (true) {
            $code === 0 => 'Clear sky',
            in_array($code, [1, 2], true) => 'Partly cloudy',
            $code === 3 => 'Overcast',
            in_array($code, [45, 48], true) => 'Fog',
            in_array($code, [51, 53, 55, 56, 57], true) => 'Drizzle',
            in_array($code, [61, 63, 65, 66, 67, 80, 81, 82], true) => 'Rain',
            in_array($code, [71, 73, 75, 77, 85, 86], true) => 'Snow',
            in_array($code, [95, 96, 99], true) => 'Thunderstorm',
            default => 'Unknown',
        };
    }

    private function icon(int $code): string
    {
        return match (true) {
            $code === 0 => 'sun',
            in_array($code, [1, 2, 3], true) => 'cloud',
            in_array($code, [45, 48], true) => 'fog',
            in_array($code, [51, 53, 55, 56, 57, 61, 63, 65, 66, 67, 80, 81, 82], true) => 'rain',
            in_array($code, [71, 73, 75, 77, 85, 86], true) => 'snow',
            in_array($code, [95, 96, 99], true) => 'storm',
            default => 'cloud',
        };
    }
}
