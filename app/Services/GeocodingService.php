<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Geocoding through OpenStreetMap Nominatim (no API key required).
 * Failures are non-fatal: the caller receives null and the UI asks the
 * administrator to enter coordinates manually.
 */
class GeocodingService
{
    public function search(string $query): ?array
    {
        $query = trim($query);

        if (! config('cargotrace.geocoding.enabled') || mb_strlen($query) < 3) {
            return null;
        }

        return Cache::remember('geocode:'.md5(mb_strtolower($query)), now()->addDay(), function () use ($query) {
            try {
                $response = Http::withHeaders([
                    'User-Agent' => config('cargotrace.geocoding.user_agent'),
                ])
                    ->timeout(config('cargotrace.geocoding.timeout'))
                    ->acceptJson()
                    ->get(rtrim(config('cargotrace.geocoding.base_url'), '/').'/search', [
                        'q' => $query,
                        'format' => 'json',
                        'limit' => 1,
                        'addressdetails' => 1,
                    ]);

                if (! $response->successful()) {
                    Log::warning('Geocoding request failed', ['status' => $response->status(), 'query' => $query]);

                    return null;
                }

                $result = $response->json('0');

                if (! is_array($result) || ! isset($result['lat'], $result['lon'])) {
                    return null;
                }

                return [
                    'display_name' => $result['display_name'] ?? $query,
                    'latitude' => round((float) $result['lat'], 7),
                    'longitude' => round((float) $result['lon'], 7),
                    'country_code' => strtoupper($result['address']['country_code'] ?? ''),
                    'city' => $result['address']['city']
                        ?? $result['address']['town']
                        ?? $result['address']['village']
                        ?? null,
                    'country' => $result['address']['country'] ?? null,
                    'provider' => 'OpenStreetMap Nominatim',
                ];
            } catch (\Throwable $e) {
                Log::warning('Geocoding request error', ['message' => $e->getMessage(), 'query' => $query]);

                return null;
            }
        });
    }
}
