<?php

declare(strict_types=1);

namespace SimpleRoute;

/**
 * Selects the best available toll source.
 *
 * - With a TollGuru API key: TollGuru is preferred.
 * - Without a key: OpenStreetMap + Overpass is used.
 * - If TollGuru is configured but unavailable/unauthorized: the request falls
 *   back to OpenStreetMap so route planning still returns toll information.
 */
final class TollCalculator
{
    private readonly TollGuruCalculator $tollGuru;
    private readonly OpenStreetMapTollCalculator $openStreetMap;

    public function __construct(
        Config $config,
        HttpClient $http,
        Cache $cache
    ) {
        $this->tollGuru = new TollGuruCalculator($config, $http, $cache);
        $this->openStreetMap = new OpenStreetMapTollCalculator($config, $http, $cache);
        $this->config = $config;
    }

    private readonly Config $config;

    /** @param array<string,mixed> $route @return array<string,mixed> */
    public function calculate(array $route, string $vehicle = '2AxlesAuto', string $payment = 'tag'): array
    {
        $apiKey = trim((string) $this->config->get('tolls.api_key', ''));

        if ($apiKey !== '') {
            $tollGuru = $this->tollGuru->calculate($route, $vehicle, $payment);
            if (($tollGuru['status'] ?? null) === 'ok') {
                $tollGuru['provider_chain'] = ['tollguru'];
                return $tollGuru;
            }

            $osm = $this->openStreetMap->calculate($route, $vehicle, $payment);
            $osm['provider_chain'] = ['tollguru', 'openstreetmap_overpass'];
            $osm['fallback_from'] = 'tollguru';
            $osm['fallback_reason'] = (string) ($tollGuru['message'] ?? 'TollGuru was unavailable.');
            return $osm;
        }

        $osm = $this->openStreetMap->calculate($route, $vehicle, $payment);
        $osm['provider_chain'] = ['openstreetmap_overpass'];
        return $osm;
    }
}
