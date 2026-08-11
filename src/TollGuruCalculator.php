<?php

declare(strict_types=1);

namespace SimpleRoute;

/**
 * Optional TollGuru integration.
 *
 * In auto mode the exact OSRM polyline is tried first. If the configured key
 * does not have TollTally / polyline access, SimpleRoute falls back to the
 * standard origin-destination TollGuru endpoint. The outer TollCalculator can
 * still fall back to OpenStreetMap if TollGuru is unavailable altogether.
 */
final class TollGuruCalculator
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

    /** @param array<string,mixed> $route @return array<string,mixed> */
    public function calculate(array $route, string $vehicle = '2AxlesAuto', string $payment = 'tag'): array
    {
        $apiKey = trim((string) $this->config->get('tolls.api_key', ''));
        $vehicle = $this->sanitizeVehicle($vehicle);
        $payment = $this->sanitizePayment($payment);

        if ($apiKey === '') {
            return $this->unavailable('TollGuru API key is not configured.', $vehicle, $payment);
        }

        $geometry = $route['geometry']['coordinates'] ?? null;
        if (!is_array($geometry) || count($geometry) < 2) {
            return $this->unavailable('Route geometry is not available for toll matching.', $vehicle, $payment);
        }

        $coordinates = $this->normalizeCoordinates($geometry);
        if (count($coordinates) < 2) {
            return $this->unavailable('Route geometry is not available for toll matching.', $vehicle, $payment);
        }

        $mode = strtolower(trim((string) $this->config->get('tolls.tollguru_mode', 'auto')));
        if (!in_array($mode, ['auto', 'polyline', 'origin_destination'], true)) {
            $mode = 'auto';
        }

        $errors = [];

        if ($mode === 'auto' || $mode === 'polyline') {
            try {
                return $this->calculatePolyline($geometry, $apiKey, $vehicle, $payment);
            } catch (\Throwable $e) {
                $errors[] = 'Polyline API: ' . $e->getMessage();
                if ($mode === 'polyline') {
                    return $this->unavailable(implode(' | ', $errors), $vehicle, $payment);
                }
            }
        }

        if ($mode === 'auto' || $mode === 'origin_destination') {
            try {
                return $this->calculateOriginDestination($coordinates, $apiKey, $vehicle, $payment);
            } catch (\Throwable $e) {
                $errors[] = 'Origin/destination API: ' . $e->getMessage();
            }
        }

        return $this->unavailable($errors !== [] ? implode(' | ', $errors) : 'TollGuru request failed.', $vehicle, $payment);
    }

    /** @param list<array{0:mixed,1:mixed}> $geometry @return array<string,mixed> */
    private function calculatePolyline(array $geometry, string $apiKey, string $vehicle, string $payment): array
    {
        $baseUrl = rtrim((string) $this->config->get('tolls.tollguru_base_url', 'https://apis.tollguru.com'), '/');
        $url = $baseUrl . '/toll/v2/complete-polyline-from-mapping-service';
        $payload = [
            'mapProvider' => (string) $this->config->get('tolls.tollguru_polyline_provider', 'custom'),
            'polyline' => $this->encodePolyline($geometry),
            'vehicle' => ['type' => $vehicle],
            'departure_time' => gmdate('c', intdiv(time(), 900) * 900),
        ];

        $data = $this->cachedTollGuruRequest('tollguru-polyline', $url, $payload, $apiKey);
        return $this->normalizeSingleRouteResponse($data, $vehicle, $payment, 'polyline');
    }

    /** @param list<array{lat:float,lon:float}> $coordinates @return array<string,mixed> */
    private function calculateOriginDestination(array $coordinates, string $apiKey, string $vehicle, string $payment): array
    {
        $baseUrl = rtrim((string) $this->config->get('tolls.tollguru_base_url', 'https://apis.tollguru.com'), '/');
        $url = $baseUrl . '/toll/v2/origin-destination-waypoints';
        $first = $coordinates[0];
        $last = $coordinates[count($coordinates) - 1];
        $serviceProvider = strtolower(trim((string) $this->config->get('tolls.tollguru_service_provider', 'here')));
        if (!in_array($serviceProvider, ['here', 'gmaps'], true)) {
            $serviceProvider = 'here';
        }

        $payload = [
            'from' => ['lat' => $first['lat'], 'lng' => $first['lon']],
            'to' => ['lat' => $last['lat'], 'lng' => $last['lon']],
            'waypoints' => [],
            'serviceProvider' => $serviceProvider,
            'vehicle' => ['type' => $vehicle],
            'departure_time' => gmdate('c', intdiv(time(), 900) * 900),
        ];

        $data = $this->cachedTollGuruRequest('tollguru-origin-destination', $url, $payload, $apiKey);
        return $this->normalizeMultiRouteResponse($data, $vehicle, $payment);
    }

    /** @param array<string,mixed> $payload @return array<string,mixed> */
    private function cachedTollGuruRequest(string $namespace, string $url, array $payload, string $apiKey): array
    {
        $cacheKey = $url . '|' . hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');
        $ttl = max(60, (int) $this->config->get('tolls.tollguru_cache_ttl', 1800));

        $data = $this->cache->remember(
            $namespace,
            $cacheKey,
            $ttl,
            fn (): array => $this->http->postJson($url, $payload, ['x-api-key: ' . $apiKey])
        );

        if (!is_array($data)) {
            throw new \RuntimeException('TollGuru returned an invalid response.');
        }

        return $data;
    }

    /** @param array<string,mixed> $data @return array<string,mixed> */
    private function normalizeSingleRouteResponse(array $data, string $vehicle, string $payment, string $mode): array
    {
        $route = is_array($data['route'] ?? null) ? $data['route'] : [];
        if ($route === []) {
            throw new \RuntimeException($this->responseError($data) ?: 'TollGuru did not return a route.');
        }

        $summary = is_array($data['summary'] ?? null) ? $data['summary'] : [];
        return $this->normalizeRoute($route, $summary, $vehicle, $payment, $mode);
    }

    /** @param array<string,mixed> $data @return array<string,mixed> */
    private function normalizeMultiRouteResponse(array $data, string $vehicle, string $payment): array
    {
        $routes = is_array($data['routes'] ?? null) ? $data['routes'] : [];
        $route = null;
        foreach ($routes as $candidate) {
            if (is_array($candidate)) {
                $route = $candidate;
                break;
            }
        }

        if (!is_array($route)) {
            throw new \RuntimeException($this->responseError($data) ?: 'TollGuru did not return a route.');
        }

        $summary = is_array($data['summary'] ?? null) ? $data['summary'] : [];
        return $this->normalizeRoute($route, $summary, $vehicle, $payment, 'origin_destination');
    }

    /** @param array<string,mixed> $route @param array<string,mixed> $summary @return array<string,mixed> */
    private function normalizeRoute(array $route, array $summary, string $vehicle, string $payment, string $mode): array
    {
        $routeSummary = is_array($route['summary'] ?? null) ? $route['summary'] : [];
        $costs = is_array($route['costs'] ?? null) ? $route['costs'] : [];
        $currency = trim((string) ($summary['currency'] ?? ($summary['units']['currencyUnit'] ?? '')));

        $available = [];
        foreach (self::ALLOWED_PAYMENTS as $method) {
            if (array_key_exists($method, $costs) && is_numeric($costs[$method])) {
                $available[$method] = round((float) $costs[$method], 2);
            }
        }

        $selectedPayment = $payment;
        $selected = $available[$selectedPayment] ?? null;
        if ($selected === null) {
            foreach (['tag', 'prepaidCard', 'cash', 'licensePlate', 'creditCard'] as $fallback) {
                if (array_key_exists($fallback, $available)) {
                    $selected = $available[$fallback];
                    $selectedPayment = $fallback;
                    break;
                }
            }
        }

        $facilities = $this->normalizeFacilities($route['tolls'] ?? [], $currency, $selectedPayment);
        $hasTolls = (bool) ($route['hasTolls'] ?? ($routeSummary['hasTolls'] ?? ($facilities !== [])));
        $pricedFacilities = 0;
        foreach ($facilities as $facility) {
            if (is_numeric($facility['amount'] ?? null)) {
                $pricedFacilities++;
            }
        }

        $totalsByCurrency = [];
        if ($selected !== null && $currency !== '') {
            $totalsByCurrency[$currency] = $selected;
        }

        return [
            'status' => 'ok',
            'provider' => 'tollguru',
            'provider_mode' => $mode,
            'has_tolls' => $hasTolls,
            'vehicle' => (string) ($summary['vehicleType'] ?? $vehicle),
            'payment' => $selectedPayment,
            'currency' => $currency !== '' ? $currency : null,
            'total' => $selected,
            'totals_by_currency' => $totalsByCurrency,
            'available_totals' => $available,
            'price_coverage' => !$hasTolls ? 'none' : ($selected === null ? 'unpriced' : 'mapped'),
            'priced_facilities' => $pricedFacilities,
            'facilities' => $facilities,
            'note' => $mode === 'polyline'
                ? 'TollGuru calculated tolls from the displayed route polyline.'
                : 'TollGuru calculated tolls between the displayed route endpoints using its configured routing provider.',
        ];
    }

    /** @return list<array<string,mixed>> */
    private function normalizeFacilities(mixed $rawGroups, string $defaultCurrency, string $selectedPayment): array
    {
        if (!is_array($rawGroups)) {
            return [];
        }

        $costKeyByPayment = [
            'tag' => 'tagCost',
            'cash' => 'cashCost',
            'licensePlate' => 'licensePlateCost',
            'creditCard' => 'creditCardCost',
            'prepaidCard' => 'prepaidCardCost',
        ];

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

                $lat = $item['lat'] ?? ($start['lat'] ?? null);
                $lon = $item['lng'] ?? ($start['lng'] ?? null);

                // Ticket-system helper rows may not contain coordinates. Keep
                // them out of the map/list because the route total already
                // includes their cost and they cannot be placed reliably.
                if ($name === '' && $road === '' && !is_numeric($lat) && !is_numeric($lon)) {
                    continue;
                }

                $costs = [];
                foreach ($costKeyByPayment as $method => $key) {
                    if (isset($item[$key]) && is_numeric($item[$key])) {
                        $costs[$method] = round((float) $item[$key], 2);
                    }
                }

                $amount = $costs[$selectedPayment] ?? null;
                if ($amount === null) {
                    foreach (['tag', 'prepaidCard', 'cash', 'licensePlate', 'creditCard'] as $fallback) {
                        if (array_key_exists($fallback, $costs)) {
                            $amount = $costs[$fallback];
                            break;
                        }
                    }
                }

                $tags = array_values(array_unique(array_filter(array_merge(
                    is_array($item['tagPrimary'] ?? null) ? $item['tagPrimary'] : [],
                    is_array($item['tagSecondary'] ?? null) ? $item['tagSecondary'] : []
                ), 'is_string')));

                $facilities[] = [
                    'name' => $name !== '' ? $name : ($road !== '' ? $road : 'Toll facility'),
                    'road' => $road !== '' ? $road : null,
                    'type' => $this->normalizeFacilityType((string) ($item['type'] ?? 'toll')),
                    'state' => trim((string) ($item['state'] ?? ($start['state'] ?? ''))) ?: null,
                    'country' => trim((string) ($item['country'] ?? ($start['country'] ?? ''))) ?: null,
                    'lat' => is_numeric($lat) ? (float) $lat : null,
                    'lon' => is_numeric($lon) ? (float) $lon : null,
                    'currency' => trim((string) ($item['currency'] ?? $defaultCurrency)) ?: null,
                    'amount' => $amount,
                    'costs' => $costs,
                    'charge_raw' => null,
                    'charge_conditional' => null,
                    'payment_methods' => array_keys($costs),
                    'tags' => $tags,
                    'source' => 'TollGuru',
                ];
            }
        }

        $unique = [];
        foreach ($facilities as $facility) {
            $key = $this->lower(
                (string) ($facility['name'] ?? '') . '|'
                . (string) ($facility['road'] ?? '') . '|'
                . (string) ($facility['lat'] ?? '') . '|'
                . (string) ($facility['lon'] ?? '')
            );
            $unique[$key] = $facility;
        }

        return array_values($unique);
    }

    private function normalizeFacilityType(string $type): string
    {
        $type = strtolower(trim($type));
        if (str_contains($type, 'gantry')) {
            return 'toll_gantry';
        }
        if (str_contains($type, 'barrier') || str_contains($type, 'booth')) {
            return 'toll_booth';
        }
        return 'toll_point';
    }

    /** @param list<array{0:mixed,1:mixed}> $geometry @return list<array{lat:float,lon:float}> */
    private function normalizeCoordinates(array $geometry): array
    {
        $result = [];
        foreach ($geometry as $point) {
            if (!is_array($point) || count($point) < 2 || !is_numeric($point[0]) || !is_numeric($point[1])) {
                continue;
            }
            $result[] = ['lat' => (float) $point[1], 'lon' => (float) $point[0]];
        }
        return $result;
    }

    private function sanitizeVehicle(string $vehicle): string
    {
        return in_array($vehicle, self::ALLOWED_VEHICLES, true) ? $vehicle : '2AxlesAuto';
    }

    private function sanitizePayment(string $payment): string
    {
        return in_array($payment, self::ALLOWED_PAYMENTS, true) ? $payment : 'tag';
    }

    /** @param list<array{0:mixed,1:mixed}> $coordinates */
    private function encodePolyline(array $coordinates): string
    {
        $result = '';
        $lastLat = 0;
        $lastLon = 0;

        foreach ($coordinates as $coordinate) {
            if (!is_array($coordinate) || count($coordinate) < 2 || !is_numeric($coordinate[0]) || !is_numeric($coordinate[1])) {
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

    /** @param array<string,mixed> $data */
    private function responseError(array $data): ?string
    {
        foreach (['message', 'error', 'value', 'status'] as $key) {
            if (isset($data[$key]) && is_string($data[$key]) && trim($data[$key]) !== '') {
                $value = trim($data[$key]);
                if (strtoupper($value) !== 'OK') {
                    return $value;
                }
            }
        }
        return null;
    }

    /** @return array<string,mixed> */
    private function unavailable(string $message, string $vehicle, string $payment): array
    {
        return [
            'status' => 'unavailable',
            'provider' => 'tollguru',
            'has_tolls' => null,
            'vehicle' => $vehicle,
            'payment' => $payment,
            'currency' => null,
            'total' => null,
            'totals_by_currency' => [],
            'available_totals' => [],
            'price_coverage' => 'unknown',
            'priced_facilities' => 0,
            'facilities' => [],
            'message' => $message,
        ];
    }

    private function lower(string $value): string
    {
        return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    }
}
