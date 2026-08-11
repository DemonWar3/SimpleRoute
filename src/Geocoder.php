<?php

declare(strict_types=1);

namespace SimpleRoute;

final class Geocoder
{
    public function __construct(
        private readonly Config $config,
        private readonly HttpClient $http,
        private readonly Cache $cache,
        private readonly RateLimiter $limiter
    ) {
    }

    /** @return array{lat: float, lon: float, display_name: string, source: string} */
    public function resolve(string $input): array
    {
        $input = trim($input);
        if ($input === '' || strlen($input) > 250) {
            throw new \InvalidArgumentException('Location must be between 1 and 250 characters.');
        }

        $coordinates = $this->parseCoordinates($input);
        if ($coordinates !== null) {
            return [
                'lat' => $coordinates[0],
                'lon' => $coordinates[1],
                'display_name' => sprintf('%.6f, %.6f', $coordinates[0], $coordinates[1]),
                'source' => 'coordinates',
            ];
        }

        $ttl = (int) $this->config->get('geocoding.cache_ttl', 2592000);
        return $this->cache->remember('geocode', strtolower($input), $ttl, function () use ($input): array {
            $this->limiter->throttleGlobal('nominatim', (int) $this->config->get('geocoding.min_interval_ms', 1100));

            $base = (string) $this->config->get('geocoding.base_url');
            $params = [
                'q' => $input,
                'format' => 'jsonv2',
                'limit' => 1,
                'addressdetails' => 1,
            ];

            $email = trim((string) $this->config->get('geocoding.contact_email', ''));
            if ($email !== '') {
                $params['email'] = $email;
            }

            $data = $this->http->getJson($base . '/search?' . http_build_query($params));
            if (!isset($data[0]['lat'], $data[0]['lon'])) {
                throw new \RuntimeException('Location could not be found. Try a more specific address.');
            }

            return [
                'lat' => (float) $data[0]['lat'],
                'lon' => (float) $data[0]['lon'],
                'display_name' => (string) ($data[0]['display_name'] ?? $input),
                'source' => 'nominatim',
            ];
        });
    }

    /** @return array{0: float, 1: float}|null */
    private function parseCoordinates(string $input): ?array
    {
        if (preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*[,;]\s*(-?\d+(?:\.\d+)?)\s*$/', $input, $matches) !== 1) {
            return null;
        }

        $lat = (float) $matches[1];
        $lon = (float) $matches[2];
        if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
            throw new \InvalidArgumentException('Coordinates are outside valid latitude/longitude ranges.');
        }

        return [$lat, $lon];
    }
}
