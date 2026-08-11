<?php

declare(strict_types=1);

namespace SimpleRoute;

final class RateLimiter
{
    public function __construct(private readonly string $directory)
    {
        if (!is_dir($this->directory)) {
            @mkdir($this->directory, 0775, true);
        }
    }

    public function hit(string $key, int $limit, int $windowSeconds = 60): bool
    {
        $file = $this->directory . '/rate-' . hash('sha256', $key) . '.json';
        $now = time();
        $data = ['start' => $now, 'count' => 0];

        $fp = fopen($file, 'c+');
        if ($fp === false) {
            return true;
        }

        try {
            if (!flock($fp, LOCK_EX)) {
                return true;
            }

            $raw = stream_get_contents($fp);
            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded) && isset($decoded['start'], $decoded['count'])) {
                    $data = $decoded;
                }
            }

            if (($now - (int) $data['start']) >= $windowSeconds) {
                $data = ['start' => $now, 'count' => 0];
            }

            if ((int) $data['count'] >= $limit) {
                return false;
            }

            $data['count'] = (int) $data['count'] + 1;
            rewind($fp);
            ftruncate($fp, 0);
            fwrite($fp, json_encode($data));
            fflush($fp);
            flock($fp, LOCK_UN);
        } finally {
            fclose($fp);
        }

        return true;
    }

    public function throttleGlobal(string $key, int $intervalMs): void
    {
        $file = $this->directory . '/throttle-' . hash('sha256', $key) . '.txt';
        $fp = fopen($file, 'c+');
        if ($fp === false) {
            return;
        }

        try {
            if (!flock($fp, LOCK_EX)) {
                return;
            }

            $raw = trim((string) stream_get_contents($fp));
            $last = is_numeric($raw) ? (float) $raw : 0.0;
            $now = microtime(true);
            $remaining = ($intervalMs / 1000) - ($now - $last);
            if ($remaining > 0) {
                usleep((int) round($remaining * 1_000_000));
            }

            rewind($fp);
            ftruncate($fp, 0);
            fwrite($fp, (string) microtime(true));
            fflush($fp);
            flock($fp, LOCK_UN);
        } finally {
            fclose($fp);
        }
    }
}
