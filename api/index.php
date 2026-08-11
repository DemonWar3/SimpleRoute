<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'name' => 'SimpleRoute API',
    'version' => '1.5.0',
    'endpoints' => [
        'GET /api/search.php?q=Istanbul&lang=tr&limit=6',
        'GET /api/geocode.php?q=Istanbul',
        'GET /api/route.php?from=Istanbul&to=Ankara&vehicle=2AxlesAuto&payment=tag',
        'POST /api/route.php {"from":"Istanbul","to":"Ankara","vehicle":"2AxlesAuto","payment":"tag"}',
    ],
    'route_response' => [
        'route' => 'distance, duration, geometry and OSRM legs',
        'details' => 'main roads, bridges/tunnels and ferry/water crossings detected from route steps',
        'tolls' => 'keyless OpenStreetMap/Overpass toll roads, toll points and mapped charge values',
    ],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
