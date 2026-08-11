<?php

declare(strict_types=1);

require dirname(__DIR__) . '/sdk/SimpleRouteClient.php';

use SimpleRoute\Sdk\SimpleRouteClient;

$client = new SimpleRouteClient('http://localhost/simpleroute');
$result = $client->route('Taksim Square, Istanbul', 'Kadikoy, Istanbul');

printf("Distance: %.2f km\n", $result['route']['distance_km']);
printf("Duration: %d min\n", $result['route']['duration_min']);
