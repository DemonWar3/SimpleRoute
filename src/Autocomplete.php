<?php

declare(strict_types=1);

namespace SimpleRoute;

final class Autocomplete
{
    public function __construct(
        private readonly Config $config,
        private readonly HttpClient $http,
        private readonly Cache $cache,
        private readonly RateLimiter $limiter
    ) {
    }

    /** @return list<array{label:string,lat:float,lon:float,type:string}> */
    public function search(string $query, string $language = 'en', int $limit = 6): array
    {
        $query = trim($query);
        if (strlen($query) < 3 || strlen($query) > 120) {
            return [];
        }

        $limit = max(1, min($limit, 8));
        $language = preg_match('/^[a-z]{2}$/i', $language) === 1 ? strtolower($language) : 'en';
        $photonLanguage = self::photonLanguage($language);
        $ttl = (int) $this->config->get('autocomplete.cache_ttl', 604800);
        $cacheKey = strtolower($language . '|' . $limit . '|' . $query);

        return $this->cache->remember('autocomplete', $cacheKey, $ttl, function () use ($query, $photonLanguage, $limit): array {
            $this->limiter->throttleGlobal('photon', (int) $this->config->get('autocomplete.min_interval_ms', 300));

            $base = rtrim((string) $this->config->get('autocomplete.base_url', 'https://photon.komoot.io'), '/');
            $params = [
                'q' => $query,
                'limit' => $limit,
                'lang' => $photonLanguage,
            ];

            // Photon documents the forward-search endpoint as /api?q=...
            $data = $this->http->getJson($base . '/api?' . http_build_query($params));
            return self::normalizePhoton($data, $limit);
        });
    }


    private static function photonLanguage(string $language): string
    {
        // The public Photon instance currently exposes translated result output
        // for a small language set. "default" returns the local OSM name, which
        // is the right choice for Turkish UI/searches in Türkiye and still keeps
        // UTF-8 Turkish queries such as "Güvenevler" fully searchable.
        return match (strtolower($language)) {
            'en', 'de', 'fr' => strtolower($language),
            default => 'default',
        };
    }

    /** @param array<string,mixed>|list<mixed> $data
     *  @return list<array{label:string,lat:float,lon:float,type:string}>
     */
    public static function normalizePhoton(array $data, int $limit = 6): array
    {
        $features = $data['features'] ?? [];
        if (!is_array($features)) {
            return [];
        }

        $results = [];
        foreach ($features as $feature) {
            if (!is_array($feature)) {
                continue;
            }

            $coordinates = $feature['geometry']['coordinates'] ?? null;
            $properties = $feature['properties'] ?? null;
            if (!is_array($coordinates) || count($coordinates) < 2 || !is_array($properties)) {
                continue;
            }

            $lon = filter_var($coordinates[0], FILTER_VALIDATE_FLOAT);
            $lat = filter_var($coordinates[1], FILTER_VALIDATE_FLOAT);
            if ($lat === false || $lon === false) {
                continue;
            }

            $label = self::buildLabel($properties);
            if ($label === '') {
                continue;
            }

            $results[] = [
                'label' => $label,
                'lat' => (float) $lat,
                'lon' => (float) $lon,
                'type' => (string) ($properties['type'] ?? $properties['osm_value'] ?? 'place'),
            ];
        }

        return array_slice($results, 0, max(1, min($limit, 8)));
    }

    /** @param array<string,mixed> $properties */
    private static function buildLabel(array $properties): string
    {
        $street = trim((string) ($properties['street'] ?? ''));
        $number = trim((string) ($properties['housenumber'] ?? ''));
        $name = trim((string) ($properties['name'] ?? ''));
        $postcode = trim((string) ($properties['postcode'] ?? ''));
        $city = trim((string) ($properties['city'] ?? $properties['town'] ?? $properties['village'] ?? $properties['district'] ?? ''));
        $state = trim((string) ($properties['state'] ?? ''));
        $country = trim((string) ($properties['country'] ?? ''));

        $primary = trim($street . ($number !== '' ? ' ' . $number : ''));
        if ($primary === '') {
            $primary = $name;
        } elseif ($name !== '' && strcasecmp($name, $street) !== 0 && stripos($primary, $name) === false) {
            $primary = $name . ', ' . $primary;
        }

        $parts = array_values(array_unique(array_filter([$primary, $postcode, $city, $state, $country], static fn ($value): bool => $value !== '')));
        return implode(', ', $parts);
    }
}
