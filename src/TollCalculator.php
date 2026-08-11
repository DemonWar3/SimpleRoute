<?php

declare(strict_types=1);

namespace SimpleRoute;

final class TollCalculator
{
    private const ALLOWED_VEHICLES = [
        '2AxlesAuto',
        '2AxlesMotorcycle',
        '2AxlesLCV',
        '2AxlesTruck',
        '2AxlesBus',
    ];

    private const ALLOWED_PAYMENTS = ['tag', 'cash', 'licensePlate', 'creditCard', 'prepaidCard'];

    public function __construct(
        private readonly Config $config,
        private readonly HttpClient $http,
        private readonly Cache $cache
    ) {
    }

    /** @param array<string, mixed> $route @return array<string, mixed> */
    public function calculate(array $route, string $vehicle = '2AxlesAuto', string $payment = 'tag'): array
    {
        $apiKey = trim((string) $this->config->get('tolls.api_key', ''));
        if ($apiKey === '') {
            return [
                'status' => 'not_configured',
                'provider' => 'tollguru',
                'has_tolls' => null,
                'vehicle' => $this->sanitizeVehicle($vehicle),
                'payment' => $this->sanitizePayment($payment),
                'currency' => null,
                'total' => null,
                'available_totals' => [],
                'facilities' => [],
            ];
        }

        $geometry = $route['geometry']['coordinates'] ?? null;
        if (!is_array($geometry) || count($geometry) < 2) {
            return $this->unavailable('Route geometry is not available for toll matching.', $vehicle, $payment);
        }

        $vehicle = $this->sanitizeVehicle($vehicle);
        $payment = $this->sanitizePayment($payment);
        $polyline = $this->encodePolyline($geometry);
        $baseUrl = rtrim((string) $this->config->get('tolls.base_url', 'https://apis.tollguru.com'), '/');
        $url = $baseUrl . '/toll/v2/complete-polyline-from-mapping-service';

        $payload = [
            'mapProvider' => 'custom',
            'polyline' => $polyline,
            'vehicle' => ['type' => $vehicle],
            'departure_time' => gmdate('c', intdiv(time(), 900) * 900),
        ];

        $cacheKey = $url . '|' . hash('sha256', json_encode($payload, JSON_UNESCAPED_SLASHES) ?: '');
        $ttl = max(60, (int) $this->config->get('tolls.cache_ttl', 1800));

        try {
            $data = $this->cache->remember('tolls', $cacheKey, $ttl, fn (): array => $this->http->postJson($url, $payload, [
                'x-api-key: ' . $apiKey,
            ]));
        } catch (\Throwable $e) {
            return $this->unavailable($e->getMessage(), $vehicle, $payment);
        }

        return $this->normalize($data, $vehicle, $payment);
    }

    private function sanitizeVehicle(string $vehicle): string
    {
        return in_array($vehicle, self::ALLOWED_VEHICLES, true) ? $vehicle : '2AxlesAuto';
    }

    private function sanitizePayment(string $payment): string
    {
        return in_array($payment, self::ALLOWED_PAYMENTS, true) ? $payment : 'tag';
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function normalize(array $data, string $vehicle, string $payment): array
    {
        $route = is_array($data['route'] ?? null) ? $data['route'] : [];
        $summary = is_array($data['summary'] ?? null) ? $data['summary'] : [];
        $costs = is_array($route['costs'] ?? null) ? $route['costs'] : [];
        $currency = (string) ($summary['currency'] ?? '');

        $available = [];
        foreach (self::ALLOWED_PAYMENTS as $method) {
            if (array_key_exists($method, $costs) && is_numeric($costs[$method])) {
                $available[$method] = round((float) $costs[$method], 2);
            }
        }

        $selected = $available[$payment] ?? null;
        if ($selected === null) {
            foreach (['tag', 'prepaidCard', 'cash', 'licensePlate', 'creditCard'] as $fallback) {
                if (isset($available[$fallback])) {
                    $selected = $available[$fallback];
                    $payment = $fallback;
                    break;
                }
            }
        }

        return [
            'status' => 'ok',
            'provider' => 'tollguru',
            'has_tolls' => (bool) ($route['hasTolls'] ?? false),
            'vehicle' => (string) ($summary['vehicleType'] ?? $vehicle),
            'payment' => $payment,
            'currency' => $currency !== '' ? $currency : null,
            'total' => $selected,
            'available_totals' => $available,
            'facilities' => $this->normalizeFacilities($route['tolls'] ?? [], $currency),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function normalizeFacilities(mixed $rawGroups, string $defaultCurrency): array
    {
        if (!is_array($rawGroups)) {
            return [];
        }

        $facilities = [];
        foreach ($rawGroups as $group) {
            $items = is_array($group) && array_is_list($group) ? $group : [$group];
            foreach ($items as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $start = is_array($item['start'] ?? null) ? $item['start'] : [];
                $end = is_array($item['end'] ?? null) ? $item['end'] : [];
                $name = trim((string) ($item['name'] ?? ''));
                if ($name === '' && ($start !== [] || $end !== [])) {
                    $startName = trim((string) ($start['name'] ?? ''));
                    $endName = trim((string) ($end['name'] ?? ''));
                    $name = trim($startName . ($startName !== '' && $endName !== '' ? ' → ' : '') . $endName);
                }
                $road = trim((string) ($item['road'] ?? ($start['road'] ?? ($end['road'] ?? ''))));

                // Helper rows such as ticket-system pricing often have neither a
                // real facility name nor usable coordinates. The total prices
                // are already represented in route.costs, so skip those rows.
                if ($name === '' && $road === '' && !isset($item['lat'], $item['lng'])) {
                    continue;
                }

                $costs = [];
                foreach ([
                    'tag' => 'tagCost',
                    'cash' => 'cashCost',
                    'licensePlate' => 'licensePlateCost',
                    'creditCard' => 'creditCardCost',
                    'prepaidCard' => 'prepaidCardCost',
                ] as $label => $key) {
                    if (isset($item[$key]) && is_numeric($item[$key])) {
                        $costs[$label] = round((float) $item[$key], 2);
                    }
                }

                $lat = $item['lat'] ?? ($start['lat'] ?? null);
                $lon = $item['lng'] ?? ($start['lng'] ?? null);
                $arrival = is_array($item['arrival'] ?? null) ? $item['arrival'] : (is_array($start['arrival'] ?? null) ? $start['arrival'] : []);

                $facilities[] = [
                    'name' => $name !== '' ? $name : ($road !== '' ? $road : 'Toll facility'),
                    'road' => $road !== '' ? $road : null,
                    'type' => (string) ($item['type'] ?? 'toll'),
                    'state' => trim((string) ($item['state'] ?? ($start['state'] ?? ''))) ?: null,
                    'country' => trim((string) ($item['country'] ?? ($start['country'] ?? ''))) ?: null,
                    'lat' => is_numeric($lat) ? (float) $lat : null,
                    'lon' => is_numeric($lon) ? (float) $lon : null,
                    'currency' => trim((string) ($item['currency'] ?? $defaultCurrency)) ?: null,
                    'costs' => $costs,
                    'tags' => array_values(array_unique(array_filter(array_merge(
                        is_array($item['tagPrimary'] ?? null) ? $item['tagPrimary'] : [],
                        is_array($item['tagSecondary'] ?? null) ? $item['tagSecondary'] : []
                    ), 'is_string'))),
                    'arrival_distance_m' => isset($arrival['distance']) && is_numeric($arrival['distance']) ? (float) $arrival['distance'] : null,
                ];
            }
        }

        $unique = [];
        foreach ($facilities as $facility) {
            $key = $this->lower((string) $facility['name'] . '|' . (string) $facility['road'] . '|' . (string) $facility['lat'] . '|' . (string) $facility['lon']);
            $unique[$key] = $facility;
        }

        return array_values($unique);
    }

    /** @return array<string, mixed> */
    private function unavailable(string $message, string $vehicle, string $payment): array
    {
        return [
            'status' => 'unavailable',
            'provider' => 'tollguru',
            'has_tolls' => null,
            'vehicle' => $this->sanitizeVehicle($vehicle),
            'payment' => $this->sanitizePayment($payment),
            'currency' => null,
            'total' => null,
            'available_totals' => [],
            'facilities' => [],
            'message' => $message,
        ];
    }

    /** @param list<array{0:mixed,1:mixed}> $coordinates */
    private function encodePolyline(array $coordinates): string
    {
        $result = '';
        $lastLat = 0;
        $lastLon = 0;

        foreach ($coordinates as $coordinate) {
            if (!is_array($coordinate) || count($coordinate) < 2) {
                continue;
            }

            $lon = (int) round(((float) $coordinate[0]) * 1e5);
            $lat = (int) round(((float) $coordinate[1]) * 1e5);
            $result .= $this->encodeSignedNumber($lat - $lastLat);
            $result .= $this->encodeSignedNumber($lon - $lastLon);
            $lastLat = $lat;
            $lastLon = $lon;
        }

        return $result;
    }

    private function encodeSignedNumber(int $value): string
    {
        $value <<= 1;
        if ($value < 0) {
            $value = ~$value;
        }

        $encoded = '';
        while ($value >= 0x20) {
            $encoded .= chr((0x20 | ($value & 0x1f)) + 63);
            $value >>= 5;
        }
        $encoded .= chr($value + 63);
        return $encoded;
    }
    private function lower(string $value): string
    {
        return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    }

}
