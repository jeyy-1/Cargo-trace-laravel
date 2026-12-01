<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Delay thresholds (hours)
    |--------------------------------------------------------------------------
    | Deterministic delay tiering used by EtaService:
    |   delay <= 0                      -> ON_TIME
    |   0 < delay <= medium_hours       -> LOW
    |   medium_hours < delay <= high    -> MEDIUM
    |   delay > high_hours              -> HIGH
    |
    | The on-time KPI treats a shipment as "on time" when it arrives no later
    | than expected_arrival + ontime_threshold_hours (Group A scenario: 12h).
    */
    'delay' => [
        'medium_hours' => (float) env('CARGOTRACE_DELAY_MEDIUM_HOURS', 6),
        'high_hours' => (float) env('CARGOTRACE_DELAY_HIGH_HOURS', 24),
        'ontime_threshold_hours' => (float) env('CARGOTRACE_ONTIME_THRESHOLD_HOURS', 12),
    ],

    /*
    |--------------------------------------------------------------------------
    | External services
    |--------------------------------------------------------------------------
    | Both providers are free and keyless. A key slot is kept for
    | OpenWeatherMap-compatible deployments; keys must live in .env only.
    */
    'geocoding' => [
        'enabled' => (bool) env('GEOCODING_ENABLED', true),
        'base_url' => env('GEOCODING_BASE_URL', 'https://nominatim.openstreetmap.org'),
        'user_agent' => env('GEOCODING_USER_AGENT', 'CargoTrace UAS Demo'),
        'timeout' => (int) env('HTTP_TIMEOUT_SECONDS', 8),
    ],

    'weather' => [
        'enabled' => (bool) env('WEATHER_ENABLED', true),
        'base_url' => env('WEATHER_BASE_URL', 'https://api.open-meteo.com/v1'),
        'api_key' => env('WEATHER_API_KEY'),
        'timeout' => (int) env('HTTP_TIMEOUT_SECONDS', 8),
        'cache_minutes' => 10,
    ],

    'map' => [
        'default_center' => [
            'lat' => 1.29027,
            'lng' => 103.851959,
        ],
        'default_zoom' => 3,
    ],

    'cargo_types' => [
        'general' => 'General Cargo',
        'electronics' => 'Electronics',
        'textile' => 'Textile & Apparel',
        'machinery' => 'Machinery',
        'perishable' => 'Perishable Goods',
        'hazardous' => 'Hazardous Materials',
        'automotive' => 'Automotive Parts',
        'pharmaceutical' => 'Pharmaceutical',
    ],
];
