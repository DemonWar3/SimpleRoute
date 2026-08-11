<?php

declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

use SimpleRoute\Api;
use SimpleRoute\Autocomplete;

try {
    $query = trim((string) ($_GET['q'] ?? ''));
    $language = trim((string) ($_GET['lang'] ?? 'en'));
    $limit = (int) ($_GET['limit'] ?? 6);

    if (strlen($query) < 3) {
        Api::json(['ok' => true, 'results' => []]);
    }

    $autocomplete = new Autocomplete($config, $http, $cache, $limiter);
    Api::json([
        'ok' => true,
        'results' => $autocomplete->search($query, $language, $limit),
    ]);
} catch (Throwable $e) {
    // Autocomplete is an enhancement. Keep the endpoint usable even when the
    // public provider is temporarily unavailable; the browser can retry the
    // provider directly and the main routing form remains functional.
    Api::json([
        'ok' => true,
        'results' => [],
        'degraded' => true,
        'warning' => 'Autocomplete provider is temporarily unavailable.',
    ]);
}
