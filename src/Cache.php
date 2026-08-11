<?php

declare(strict_types=1);

namespace SimpleRoute;

final class Cache
{
    public function __construct(private readonly string $directory)
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0775, true) && !is_dir($this->directory)) {
            throw new \RuntimeException('Unable to create cache directory.');
        }
    }

    public function remember(string $namespace, string $key, int $ttl, callable $resolver): mixed
    {
        $file = $this->file($namespace, $key);
        if (is_file($file) && (time() - (int) filemtime($file)) < $ttl) {
            $raw = file_get_contents($file);
            if ($raw !== false) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded) && array_key_exists('value', $decoded)) {
                    return $decoded['value'];
                }
            }
        }

        $value = $resolver();
        $payload = json_encode(['stored_at' => time(), 'value' => $value], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($payload !== false) {
            @file_put_contents($file, $payload, LOCK_EX);
        }

        return $value;
    }

    private function file(string $namespace, string $key): string
    {
        $safeNamespace = preg_replace('/[^a-z0-9_-]/i', '_', $namespace) ?: 'default';
        return $this->directory . '/' . $safeNamespace . '-' . hash('sha256', $key) . '.json';
    }
}
