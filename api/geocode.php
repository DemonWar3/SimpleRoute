<?php

declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

use SimpleRoute\Api;

try {
    $query = trim((string) ($_GET['q'] ?? ''));
    if ($query === '') {
        Api::json(['ok' => false, 'error' => 'Missing q parameter.'], 422);
    }

    Api::json(['ok' => true, 'location' => $geocoder->resolve($query)]);
} catch (InvalidArgumentException $e) {
    Api::json(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (Throwable $e) {
    Api::json(['ok' => false, 'error' => $e->getMessage()], 502);
}
