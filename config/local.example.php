<?php

return [
    // Optional local overrides. Copy this file to local.php.
    // local.php is ignored by Git and is the recommended place for API keys.
    'tolls' => [
        // When a TollGuru key is present, SimpleRoute prefers TollGuru.
        // Without a key, OpenStreetMap + Overpass is used automatically.
        // 'api_key' => 'YOUR_TOLLGURU_API_KEY',

        // auto: polyline first, then origin/destination if the key is not
        // authorized for TollTally / polyline access.
        // 'tollguru_mode' => 'auto',

        // 'overpass_url' => 'https://your-overpass-instance.example/api/interpreter',
        // 'corridor_m' => 1800,
    ],
];
