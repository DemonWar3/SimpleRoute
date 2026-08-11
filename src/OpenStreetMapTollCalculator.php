<?php

declare(strict_types=1);

namespace SimpleRoute;

/**
 * Keyless, best-effort toll discovery based on OpenStreetMap data exposed
 * through Overpass API. Prices are only returned when a mapper has supplied
 * a machine-readable charge value. Unknown prices are never treated as zero.
 */
final class OpenStreetMapTollCalculator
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
        $vehicle = $this->sanitizeVehicle($vehicle);
        $payment = $this->sanitizePayment($payment);
        $geometry = $route['geometry']['coordinates'] ?? null;

        if (!is_array($geometry) || count($geometry) < 2) {
            return $this->unavailable('Route geometry is not available for toll matching.', $vehicle, $payment);
        }

        $coordinates = $this->normalizeCoordinates($geometry);
        if (count($coordinates) < 2) {
            return $this->unavailable('Route geometry is not available for toll matching.', $vehicle, $payment);
        }

        $url = rtrim((string) $this->config->get('tolls.overpass_url', 'https://overpass-api.de/api/interpreter'), '/');
        $query = $this->buildOverpassQuery($coordinates, $vehicle);
        $cacheKey = $url . '|' . hash('sha256', $query);
        $ttl = max(300, (int) $this->config->get('tolls.cache_ttl', 21600));

        try {
            $data = $this->cache->remember(
                'tolls-osm',
                $cacheKey,
                $ttl,
                fn (): array => $this->http->postFormJson($url, ['data' => $query])
            );
        } catch (\Throwable $e) {
            return $this->unavailable($e->getMessage(), $vehicle, $payment);
        }

        return $this->normalize($data, $coordinates, $vehicle, $payment);
    }

    private function sanitizeVehicle(string $vehicle): string
    {
        return in_array($vehicle, self::ALLOWED_VEHICLES, true) ? $vehicle : '2AxlesAuto';
    }

    private function sanitizePayment(string $payment): string
    {
        return in_array($payment, self::ALLOWED_PAYMENTS, true) ? $payment : 'tag';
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

    /** @param list<array{lat:float,lon:float}> $coordinates */
    private function buildOverpassQuery(array $coordinates, string $vehicle): string
    {
        $corridor = max(500, min(5000, (int) $this->config->get('tolls.corridor_m', 1800)));
        $maxBoxes = max(4, min(32, (int) $this->config->get('tolls.max_query_boxes', 22)));
        $boxes = $this->corridorBoxes($coordinates, $corridor, $maxBoxes);
        $vehicleKeys = $this->vehicleTollKeys($vehicle);

        $parts = [];
        foreach ($boxes as $box) {
            $bbox = sprintf('%.6f,%.6f,%.6f,%.6f', $box['south'], $box['west'], $box['north'], $box['east']);
            $parts[] = 'node["barrier"="toll_booth"](' . $bbox . ');';
            $parts[] = 'node["highway"="toll_gantry"](' . $bbox . ');';
            $parts[] = 'way["toll"](' . $bbox . ');';
            foreach ($vehicleKeys as $key) {
                $parts[] = 'way["toll:' . $key . '"](' . $bbox . ');';
            }
        }

        return "[out:json][timeout:25];\n(\n" . implode("\n", $parts) . "\n);\nout tags center qt;";
    }

    /**
     * Break the route into a limited number of local bounding boxes. This is
     * friendlier to shared Overpass instances than requesting one huge bbox.
     *
     * @param list<array{lat:float,lon:float}> $coordinates
     * @return list<array{south:float,west:float,north:float,east:float}>
     */
    private function corridorBoxes(array $coordinates, int $corridorMeters, int $maxBoxes): array
    {
        $total = 0.0;
        for ($i = 1, $count = count($coordinates); $i < $count; $i++) {
            $total += $this->distanceMeters($coordinates[$i - 1], $coordinates[$i]);
        }

        $target = max(12000.0, $total / $maxBoxes);
        $chunks = [];
        $chunk = [$coordinates[0]];
        $distance = 0.0;

        for ($i = 1, $count = count($coordinates); $i < $count; $i++) {
            $distance += $this->distanceMeters($coordinates[$i - 1], $coordinates[$i]);
            $chunk[] = $coordinates[$i];
            if ($distance >= $target && count($chunks) < $maxBoxes - 1) {
                $chunks[] = $chunk;
                $chunk = [$coordinates[$i]];
                $distance = 0.0;
            }
        }
        if (count($chunk) > 1 || $chunks === []) {
            $chunks[] = $chunk;
        }

        $boxes = [];
        foreach ($chunks as $points) {
            $lats = array_column($points, 'lat');
            $lons = array_column($points, 'lon');
            $midLat = (min($lats) + max($lats)) / 2;
            $latPad = $corridorMeters / 111320.0;
            $cos = max(0.2, cos(deg2rad($midLat)));
            $lonPad = $corridorMeters / (111320.0 * $cos);
            $boxes[] = [
                'south' => max(-90.0, min($lats) - $latPad),
                'west' => max(-180.0, min($lons) - $lonPad),
                'north' => min(90.0, max($lats) + $latPad),
                'east' => min(180.0, max($lons) + $lonPad),
            ];
        }

        return $boxes;
    }

    /** @return list<string> */
    private function vehicleTollKeys(string $vehicle): array
    {
        return match ($vehicle) {
            '2AxlesMotorcycle' => ['motorcycle', 'motor_vehicle'],
            '2AxlesLCV' => ['goods', 'motorcar', 'motor_vehicle'],
            '2AxlesTruck' => ['hgv', 'goods', 'motor_vehicle'],
            '2AxlesBus' => ['bus', 'psv', 'motor_vehicle'],
            default => ['motorcar', 'motor_vehicle'],
        };
    }

    /** @param array<string,mixed> $data @param list<array{lat:float,lon:float}> $route */
    private function normalize(array $data, array $route, string $vehicle, string $payment): array
    {
        $raw = is_array($data['elements'] ?? null) ? $data['elements'] : [];
        $maxDistance = max(300.0, min(3500.0, (float) $this->config->get('tolls.match_distance_m', 1250)));
        $seen = [];
        $facilities = [];

        foreach ($raw as $element) {
            if (!is_array($element)) {
                continue;
            }
            $type = (string) ($element['type'] ?? '');
            $id = (string) ($element['id'] ?? '');
            if ($type === '' || $id === '') {
                continue;
            }
            $uniqueId = $type . ':' . $id;
            if (isset($seen[$uniqueId])) {
                continue;
            }
            $seen[$uniqueId] = true;

            $tags = is_array($element['tags'] ?? null) ? $element['tags'] : [];
            if (!$this->isTolledForVehicle($tags, $vehicle)) {
                continue;
            }

            $lat = $element['lat'] ?? ($element['center']['lat'] ?? null);
            $lon = $element['lon'] ?? ($element['center']['lon'] ?? null);
            if (!is_numeric($lat) || !is_numeric($lon)) {
                continue;
            }
            $lat = (float) $lat;
            $lon = (float) $lon;
            $distance = $this->distanceToRouteMeters(['lat' => $lat, 'lon' => $lon], $route);
            if ($distance > $maxDistance) {
                continue;
            }

            $charge = $this->chargeForVehicle($tags, $vehicle);
            $name = trim((string) ($tags['name'] ?? $tags['operator'] ?? $tags['ref'] ?? ''));
            $road = trim((string) ($tags['ref'] ?? $tags['name'] ?? ''));
            $featureType = $this->featureType($tags, $type);

            $facilities[] = [
                'osm_id' => $uniqueId,
                'name' => $name !== '' ? $name : $this->defaultFeatureName($featureType),
                'road' => $road !== '' && $road !== $name ? $road : null,
                'type' => $featureType,
                'lat' => $lat,
                'lon' => $lon,
                'currency' => $charge['currency'],
                'amount' => $charge['amount'],
                'charge_raw' => $charge['raw'],
                'charge_conditional' => $charge['conditional'],
                'payment_methods' => $this->paymentMethods($tags),
                'distance_from_route_m' => round($distance),
                'source' => 'OpenStreetMap',
            ];
        }

        usort($facilities, static fn (array $a, array $b): int => ($a['distance_from_route_m'] ?? 0) <=> ($b['distance_from_route_m'] ?? 0));
        $facilities = $this->deduplicateNearbyFacilities($facilities);
        $facilities = $this->coalesceTollRoads($facilities);

        $totals = [];
        $priced = 0;
        foreach ($facilities as $facility) {
            if (!is_numeric($facility['amount'] ?? null) || empty($facility['currency'])) {
                continue;
            }
            $currency = (string) $facility['currency'];
            $totals[$currency] = round(($totals[$currency] ?? 0.0) + (float) $facility['amount'], 2);
            $priced++;
        }

        $currency = count($totals) === 1 ? (string) array_key_first($totals) : null;
        $total = $currency !== null ? $totals[$currency] : null;
        $hasTolls = count($facilities) > 0;
        $coverage = !$hasTolls ? 'none' : ($priced === 0 ? 'unpriced' : ($priced === count($facilities) ? 'mapped' : 'partial'));

        return [
            'status' => 'ok',
            'provider' => 'openstreetmap_overpass',
            'has_tolls' => $hasTolls,
            'vehicle' => $vehicle,
            'payment' => $payment,
            'currency' => $currency,
            'total' => $total,
            'totals_by_currency' => $totals,
            'price_coverage' => $coverage,
            'priced_facilities' => $priced,
            'facilities' => $facilities,
            'note' => 'Prices are included only where OpenStreetMap contains a parseable charge tag.',
        ];
    }

    /** @param array<string,mixed> $tags */
    private function isTolledForVehicle(array $tags, string $vehicle): bool
    {
        $specific = $this->vehicleTollKeys($vehicle);
        foreach ($specific as $key) {
            $value = strtolower(trim((string) ($tags['toll:' . $key] ?? '')));
            if (in_array($value, ['yes', 'true', '1', 'only'], true)) {
                return true;
            }
            if ($value === 'no') {
                return false;
            }
        }

        $general = strtolower(trim((string) ($tags['toll'] ?? '')));
        if (in_array($general, ['yes', 'true', '1', 'only'], true)) {
            return true;
        }
        if ($general === 'no') {
            return false;
        }

        return ($tags['barrier'] ?? null) === 'toll_booth' || ($tags['highway'] ?? null) === 'toll_gantry';
    }

    /** @param array<string,mixed> $tags @return array{amount:?float,currency:?string,raw:?string,conditional:?string} */
    private function chargeForVehicle(array $tags, string $vehicle): array
    {
        $candidates = [];
        foreach ($this->vehicleTollKeys($vehicle) as $key) {
            $candidates[] = 'charge:' . $key;
        }
        $candidates = array_merge($candidates, ['charge', 'fee:amount', 'fee:price']);

        $raw = null;
        foreach ($candidates as $key) {
            if (isset($tags[$key]) && is_scalar($tags[$key]) && trim((string) $tags[$key]) !== '') {
                $raw = trim((string) $tags[$key]);
                break;
            }
        }

        $conditional = null;
        foreach ($this->vehicleTollKeys($vehicle) as $key) {
            $conditionalKey = 'charge:' . $key . ':conditional';
            if (isset($tags[$conditionalKey])) {
                $conditional = trim((string) $tags[$conditionalKey]);
                break;
            }
        }
        if ($conditional === null && isset($tags['charge:conditional'])) {
            $conditional = trim((string) $tags['charge:conditional']);
        }

        $parsed = $this->parseCharge($raw);
        return [
            'amount' => $parsed['amount'],
            'currency' => $parsed['currency'],
            'raw' => $raw,
            'conditional' => $conditional ?: null,
        ];
    }

    /** @return array{amount:?float,currency:?string} */
    private function parseCharge(?string $raw): array
    {
        if ($raw === null || $raw === '' || str_contains($raw, '/') || str_contains($raw, ';') || str_contains($raw, '@')) {
            return ['amount' => null, 'currency' => null];
        }

        $normalized = trim(str_replace(',', '.', $raw));
        if (preg_match('/^([0-9]+(?:\.[0-9]+)?)\s*(TRY|TL|₺|EUR|€|USD|\$|GBP|£|[A-Z]{3})$/u', $normalized, $m) !== 1) {
            return ['amount' => null, 'currency' => null];
        }

        $currency = strtoupper($m[2]);
        $currency = match ($currency) {
            'TL', '₺' => 'TRY',
            '€' => 'EUR',
            '$' => 'USD',
            '£' => 'GBP',
            default => $currency,
        };

        return ['amount' => round((float) $m[1], 2), 'currency' => $currency];
    }

    /** @param array<string,mixed> $tags @return list<string> */
    private function paymentMethods(array $tags): array
    {
        $methods = [];
        foreach ($tags as $key => $value) {
            if (!is_string($key) || !str_starts_with($key, 'payment:')) {
                continue;
            }
            $value = strtolower(trim((string) $value));
            if (!in_array($value, ['yes', 'only', 'interval'], true)) {
                continue;
            }
            $method = substr($key, strlen('payment:'));
            if ($method !== '') {
                $methods[] = $method;
            }
        }
        return array_values(array_unique($methods));
    }

    /** @param array<string,mixed> $tags */
    private function featureType(array $tags, string $osmType): string
    {
        if (($tags['barrier'] ?? null) === 'toll_booth') {
            return 'toll_booth';
        }
        if (($tags['highway'] ?? null) === 'toll_gantry') {
            return 'toll_gantry';
        }
        return $osmType === 'way' ? 'toll_road' : 'toll_point';
    }

    private function defaultFeatureName(string $type): string
    {
        return match ($type) {
            'toll_booth' => 'Toll booth',
            'toll_gantry' => 'Toll gantry',
            'toll_road' => 'Toll road',
            default => 'Toll point',
        };
    }

    /** @param list<array<string,mixed>> $facilities @return list<array<string,mixed>> */
    private function coalesceTollRoads(array $facilities): array
    {
        $result = [];
        $roadKeys = [];
        foreach ($facilities as $facility) {
            if (($facility['type'] ?? null) !== 'toll_road') {
                $result[] = $facility;
                continue;
            }

            $key = $this->lower(trim((string) ($facility['name'] ?? '')) . '|' . trim((string) ($facility['road'] ?? '')))
                . '|' . (string) ($facility['amount'] ?? '')
                . '|' . (string) ($facility['currency'] ?? '');
            if ($key === '|||' || isset($roadKeys[$key])) {
                continue;
            }
            $roadKeys[$key] = true;
            $result[] = $facility;
        }
        return $result;
    }

    /** @param list<array<string,mixed>> $facilities @return list<array<string,mixed>> */
    private function deduplicateNearbyFacilities(array $facilities): array
    {
        $result = [];
        foreach ($facilities as $candidate) {
            $duplicate = false;
            foreach ($result as $existing) {
                if (($candidate['osm_id'] ?? null) === ($existing['osm_id'] ?? null)) {
                    $duplicate = true;
                    break;
                }

                $sameCharge = ($candidate['amount'] ?? null) !== null
                    && ($candidate['amount'] ?? null) === ($existing['amount'] ?? null)
                    && ($candidate['currency'] ?? null) === ($existing['currency'] ?? null);
                if (!$sameCharge) {
                    continue;
                }

                $a = ['lat' => (float) $candidate['lat'], 'lon' => (float) $candidate['lon']];
                $b = ['lat' => (float) $existing['lat'], 'lon' => (float) $existing['lon']];
                if ($this->distanceMeters($a, $b) < 250.0) {
                    $duplicate = true;
                    break;
                }
            }
            if (!$duplicate) {
                $result[] = $candidate;
            }
        }
        return $result;
    }

    /** @param array{lat:float,lon:float} $point @param list<array{lat:float,lon:float}> $route */
    private function distanceToRouteMeters(array $point, array $route): float
    {
        $best = INF;
        $stride = max(1, intdiv(count($route), 350));
        for ($i = 0, $count = count($route); $i < $count; $i += $stride) {
            $best = min($best, $this->distanceMeters($point, $route[$i]));
        }
        $last = $route[count($route) - 1];
        return min($best, $this->distanceMeters($point, $last));
    }

    /** @param array{lat:float,lon:float} $a @param array{lat:float,lon:float} $b */
    private function distanceMeters(array $a, array $b): float
    {
        $earth = 6371000.0;
        $lat1 = deg2rad($a['lat']);
        $lat2 = deg2rad($b['lat']);
        $dLat = $lat2 - $lat1;
        $dLon = deg2rad($b['lon'] - $a['lon']);
        $h = sin($dLat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dLon / 2) ** 2;
        return $earth * 2 * atan2(sqrt($h), sqrt(max(0.0, 1 - $h)));
    }

    private function lower(string $value): string
    {
        return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    }

    /** @return array<string,mixed> */
    private function unavailable(string $message, string $vehicle, string $payment): array
    {
        return [
            'status' => 'unavailable',
            'provider' => 'openstreetmap_overpass',
            'has_tolls' => null,
            'vehicle' => $vehicle,
            'payment' => $payment,
            'currency' => null,
            'total' => null,
            'totals_by_currency' => [],
            'price_coverage' => 'unknown',
            'priced_facilities' => 0,
            'facilities' => [],
            'message' => $message,
        ];
    }
}
