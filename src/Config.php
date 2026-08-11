<?php

declare(strict_types=1);

namespace SimpleRoute;

final class Config
{
    /** @var array<string, mixed> */
    private array $data;

    public function __construct(?string $file = null)
    {
        $path = $file ?? dirname(__DIR__) . '/config/app.php';
        $config = require $path;

        if (!is_array($config)) {
            throw new \RuntimeException('Configuration file must return an array.');
        }

        $localPath = dirname(__DIR__) . '/config/local.php';
        if (is_file($localPath)) {
            $local = require $localPath;
            if (!is_array($local)) {
                throw new \RuntimeException('Local configuration file must return an array.');
            }
            $config = array_replace_recursive($config, $local);
        }

        $this->data = $config;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->data;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }
}
