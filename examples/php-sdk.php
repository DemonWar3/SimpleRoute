<?php

declare(strict_types=1);

require dirname(__DIR__) . '/sdk/SimpleRouteClient.php';

use SimpleRoute\Sdk\SimpleRouteClient;

$client = new SimpleRouteClient('http://localhost/simpleroute');
$result = $client->route('Istanbul', 'Ankara', [
    'vehicle' => '2AxlesAuto',
    'payment' => 'tag',
]);

printf("Distance: %.2f km\n", $result['route']['distance_km']);
printf("Duration: %d min\n", $result['route']['duration_min']);

if (($result['tolls']['status'] ?? '') === 'ok') {
    printf("Toll total: %s %s\n", (string) ($result['tolls']['total'] ?? '0'), (string) ($result['tolls']['currency'] ?? ''));
}
