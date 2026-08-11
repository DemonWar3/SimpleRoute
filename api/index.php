<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'name' => 'SimpleRoute API',
    'version' => '1.1.0',
    'endpoints' => [
        'GET /api/search.php?q=Istanbul&lang=tr&limit=6',
        'GET /api/geocode.php?q=Istanbul',
        'GET /api/route.php?from=Istanbul&to=Ankara',
        'POST /api/route.php {"from":"Istanbul","to":"Ankara"}',
    ],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
