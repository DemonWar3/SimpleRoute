<?php

declare(strict_types=1);

return [
    'app_name' => getenv('SIMPLEROUTE_APP_NAME') ?: 'SimpleRoute',
    'default_locale' => getenv('SIMPLEROUTE_LOCALE') ?: 'en',

    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', getenv('SIMPLEROUTE_ALLOWED_ORIGINS') ?: '*')
    ))),

    'geocoding' => [
        'base_url' => rtrim(getenv('SIMPLEROUTE_NOMINATIM_URL') ?: 'https://nominatim.openstreetmap.org', '/'),
        'contact_email' => getenv('SIMPLEROUTE_CONTACT_EMAIL') ?: '',
        'cache_ttl' => 86400 * 30,
        'min_interval_ms' => 1100,
    ],

    'autocomplete' => [
        'base_url' => rtrim(getenv('SIMPLEROUTE_AUTOCOMPLETE_URL') ?: 'https://photon.komoot.io', '/'),
        'public_url' => rtrim(getenv('SIMPLEROUTE_AUTOCOMPLETE_PUBLIC_URL') ?: 'https://photon.komoot.io', '/'),
        'cache_ttl' => 86400 * 7,
        'min_interval_ms' => 250,
    ],

    'routing' => [
        'base_url' => rtrim(getenv('SIMPLEROUTE_OSRM_URL') ?: 'https://router.project-osrm.org', '/'),
        'profile' => getenv('SIMPLEROUTE_OSRM_PROFILE') ?: 'driving',
        'alternatives' => 3,
        'cache_ttl' => 3600,
    ],

    // Toll pricing is optional because accurate charges require a toll-data
    // provider. The key is server-side only and must never be exposed to JS.
    'tolls' => [
        'base_url' => rtrim(getenv('SIMPLEROUTE_TOLLGURU_URL') ?: 'https://apis.tollguru.com', '/'),
        'api_key' => getenv('SIMPLEROUTE_TOLLGURU_API_KEY') ?: '',
        'cache_ttl' => 1800,
    ],

    'map' => [
        'tile_url' => getenv('SIMPLEROUTE_TILE_URL') ?: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
        'attribution' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        'satellite_tile_url' => getenv('SIMPLEROUTE_SATELLITE_TILE_URL') ?: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
        'satellite_attribution' => 'Tiles &copy; Esri &mdash; Source: Esri, Maxar, Earthstar Geographics, and the GIS User Community',
    ],

    'http' => [
        'connect_timeout' => 5,
        'timeout' => 20,
        'user_agent' => getenv('SIMPLEROUTE_USER_AGENT') ?: 'SimpleRoute/1.5 (local installation)',
    ],

    'api' => [
        'rate_limit_per_minute' => 60,
    ],
];
