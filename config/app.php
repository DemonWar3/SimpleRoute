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
        'min_interval_ms' => 150,
    ],

    'routing' => [
        'base_url' => rtrim(getenv('SIMPLEROUTE_OSRM_URL') ?: 'https://router.project-osrm.org', '/'),
        'profile' => getenv('SIMPLEROUTE_OSRM_PROFILE') ?: 'driving',
        'alternatives' => 3,
        'cache_ttl' => 3600,
    ],

    // Toll source selection:
    // 1) If api_key is configured, TollGuru is preferred.
    // 2) If no key is configured (or TollGuru fails), OpenStreetMap + Overpass is used.
    // In auto mode SimpleRoute first tries TollGuru's exact-route polyline endpoint,
    // then its standard origin/destination endpoint before falling back to OSM.
    'tolls' => [
        'api_key' => getenv('SIMPLEROUTE_TOLLGURU_API_KEY') ?: '',
        'tollguru_base_url' => rtrim(getenv('SIMPLEROUTE_TOLLGURU_URL') ?: 'https://apis.tollguru.com', '/'),
        'tollguru_mode' => getenv('SIMPLEROUTE_TOLLGURU_MODE') ?: 'auto', // auto | polyline | origin_destination
        'tollguru_service_provider' => getenv('SIMPLEROUTE_TOLLGURU_SERVICE_PROVIDER') ?: 'here',
        'tollguru_polyline_provider' => getenv('SIMPLEROUTE_TOLLGURU_POLYLINE_PROVIDER') ?: 'custom',
        'tollguru_cache_ttl' => 1800,

        'overpass_url' => rtrim(getenv('SIMPLEROUTE_OVERPASS_URL') ?: 'https://overpass-api.de/api/interpreter', '/'),
        'cache_ttl' => 21600,
        'corridor_m' => 1800,
        'match_distance_m' => 1250,
        'max_query_boxes' => 22,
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
        'user_agent' => getenv('SIMPLEROUTE_USER_AGENT') ?: 'SimpleRoute/1.8 (local installation)',
    ],

    'api' => [
        'rate_limit_per_minute' => 60,
    ],
];
