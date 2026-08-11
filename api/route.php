<?php

declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

use SimpleRoute\Api;

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $payload = [];

    if ($method === 'POST') {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains(strtolower($contentType), 'application/json')) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode($raw ?: '{}', true);
            $payload = is_array($decoded) ? $decoded : [];
        } else {
            $payload = $_POST;
        }
    } else {
        $payload = $_GET;
    }

    $from = trim((string) ($payload['from'] ?? ''));
    $to = trim((string) ($payload['to'] ?? ''));
    $vehicle = trim((string) ($payload['vehicle'] ?? '2AxlesAuto'));
    $payment = trim((string) ($payload['payment'] ?? 'tag'));

    if ($from === '' || $to === '') {
        Api::json(['ok' => false, 'error' => 'Both from and to are required.'], 422);
    }

    Api::json($api->routeFromInputs($from, $to, $vehicle, $payment));
} catch (InvalidArgumentException $e) {
    Api::json(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (Throwable $e) {
    Api::json(['ok' => false, 'error' => $e->getMessage()], 502);
}
