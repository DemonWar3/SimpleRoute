<?php

declare(strict_types=1);

namespace SimpleRoute;

final class Cors
{
    public static function apply(Config $config): void
    {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        $allowed = $config->get('allowed_origins', ['*']);
        $allowed = is_array($allowed) ? $allowed : ['*'];

        if ($origin !== '' && self::isAllowed($origin, $allowed)) {
            header('Access-Control-Allow-Origin: ' . ($allowed === ['*'] ? '*' : $origin));
            header('Vary: Origin');
        } elseif (in_array('*', $allowed, true)) {
            header('Access-Control-Allow-Origin: *');
        }

        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Accept');
        header('Access-Control-Max-Age: 86400');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }

    /** @param list<string> $allowed */
    private static function isAllowed(string $origin, array $allowed): bool
    {
        if (in_array('*', $allowed, true) || in_array($origin, $allowed, true)) {
            return true;
        }

        $host = parse_url($origin, PHP_URL_HOST);
        $scheme = parse_url($origin, PHP_URL_SCHEME);
        if (!is_string($host) || !is_string($scheme)) {
            return false;
        }

        foreach ($allowed as $pattern) {
            if (!str_contains($pattern, '*')) {
                continue;
            }

            $patternHost = parse_url($pattern, PHP_URL_HOST);
            $patternScheme = parse_url($pattern, PHP_URL_SCHEME);
            if (!is_string($patternHost) || !is_string($patternScheme) || $patternScheme !== $scheme) {
                continue;
            }

            $regex = '/^' . str_replace('\\*', '[^.]+', preg_quote($patternHost, '/')) . '$/i';
            if (preg_match($regex, $host) === 1) {
                return true;
            }
        }

        return false;
    }
}
