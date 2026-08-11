<?php

declare(strict_types=1);

namespace SimpleRoute;

final class Router
{
    public function __construct(
        private readonly Config $config,
        private readonly HttpClient $http,
        private readonly Cache $cache
    ) {
    }

    /**
     * @param array{lat: float, lon: float} $from
     * @param array{lat: float, lon: float} $to
     * @return array<string, mixed>
     */
    public function route(array $from, array $to): array
    {
        foreach ([$from, $to] as $point) {
            if (!isset($point['lat'], $point['lon'])) {
                throw new \InvalidArgumentException('Both route points require lat and lon.');
            }
        }

        $base = (string) $this->config->get('routing.base_url');
        $profile = preg_replace('/[^a-z0-9_-]/i', '', (string) $this->config->get('routing.profile', 'driving')) ?: 'driving';
        $alternatives = max(1, min(5, (int) $this->config->get('routing.alternatives', 3)));

        $coordinatePath = sprintf('%.6f,%.6f;%.6f,%.6f', $from['lon'], $from['lat'], $to['lon'], $to['lat']);
        $query = http_build_query([
            'overview' => 'full',
            'geometries' => 'geojson',
            'steps' => 'true',
            'alternatives' => $alternatives,
        ]);
        $url = $base . '/route/v1/' . rawurlencode($profile) . '/' . $coordinatePath . '?' . $query;

        $ttl = (int) $this->config->get('routing.cache_ttl', 3600);
        $data = $this->cache->remember('route', $url, $ttl, fn (): array => $this->http->getJson($url));

        if (($data['code'] ?? null) !== 'Ok' || empty($data['routes']) || !is_array($data['routes'])) {
            throw new \RuntimeException('No route could be calculated for these locations.');
        }

        $routes = array_values(array_filter($data['routes'], static fn ($route): bool => is_array($route) && isset($route['distance'], $route['duration'])));
        if ($routes === []) {
            throw new \RuntimeException('Routing service returned no usable route.');
        }

        usort($routes, static fn (array $a, array $b): int => ((float) $a['distance']) <=> ((float) $b['distance']));
        $selected = $routes[0];

        return [
            'distance_m' => round((float) $selected['distance'], 1),
            'distance_km' => round(((float) $selected['distance']) / 1000, 2),
            'duration_s' => round((float) $selected['duration']),
            'duration_min' => (int) ceil(((float) $selected['duration']) / 60),
            'geometry' => $selected['geometry'] ?? null,
            'legs' => $selected['legs'] ?? [],
            'alternatives_considered' => count($routes),
            'selection' => 'shortest_distance_among_returned_alternatives',
            'provider' => 'osrm',
        ];
    }
}
