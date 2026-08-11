<?php

declare(strict_types=1);

namespace SimpleRoute;

final class Api
{
    public function __construct(
        private readonly Config $config,
        private readonly Geocoder $geocoder,
        private readonly Router $router,
        private readonly TollCalculator $tolls,
        private readonly RouteInspector $inspector,
        private readonly RateLimiter $limiter
    ) {
    }

    public function enforceRateLimit(): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $limit = max(1, (int) $this->config->get('api.rate_limit_per_minute', 60));
        if (!$this->limiter->hit('api:' . $ip, $limit, 60)) {
            self::json(['ok' => false, 'error' => 'Too many requests. Please try again shortly.'], 429);
        }
    }

    /** @return array<string, mixed> */
    public function routeFromInputs(
        string $fromInput,
        string $toInput,
        string $vehicle = '2AxlesAuto',
        string $payment = 'tag'
    ): array {
        $from = $this->geocoder->resolve($fromInput);
        $to = $this->geocoder->resolve($toInput);
        $route = $this->router->route($from, $to);
        $details = $this->inspector->inspect($route);
        $tolls = $this->tolls->calculate($route, $vehicle, $payment);

        return [
            'ok' => true,
            'from' => $from,
            'to' => $to,
            'route' => $route,
            'details' => $details,
            'tolls' => $tolls,
        ];
    }

    public static function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit;
    }
}
