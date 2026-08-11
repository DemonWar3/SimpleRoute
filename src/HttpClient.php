<?php

declare(strict_types=1);

namespace SimpleRoute;

final class HttpClient
{
    public function __construct(private readonly Config $config)
    {
    }

    /** @return array<string, mixed>|list<mixed> */
    public function getJson(string $url, array $headers = []): array
    {
        $userAgent = (string) $this->config->get('http.user_agent', 'SimpleRoute/1.0');
        $requestHeaders = array_merge([
            'Accept: application/json',
            'User-Agent: ' . $userAgent,
        ], $headers);

        $attempts = 2;
        $lastError = null;

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                if (function_exists('curl_init')) {
                    [$status, $body] = $this->requestWithCurl($url, $requestHeaders);
                } else {
                    [$status, $body] = $this->requestWithStreams($url, $requestHeaders);
                }

                if ($status >= 200 && $status < 300) {
                    $decoded = json_decode($body, true);
                    if (!is_array($decoded)) {
                        throw new \RuntimeException('Remote service returned invalid JSON.');
                    }

                    return $decoded;
                }

                if (!$this->isTransientStatus($status) || $attempt === $attempts) {
                    throw new \RuntimeException('Remote service returned HTTP ' . $status . '.');
                }

                $lastError = new \RuntimeException('Remote service returned HTTP ' . $status . '.');
            } catch (\RuntimeException $e) {
                $lastError = $e;
                if ($attempt === $attempts) {
                    throw $e;
                }
            }

            usleep(350000 * $attempt);
        }

        throw $lastError ?? new \RuntimeException('Remote service request failed.');
    }

    private function isTransientStatus(int $status): bool
    {
        return in_array($status, [408, 425, 500, 502, 503, 504], true);
    }

    /** @param list<string> $headers @return array{0:int,1:string} */
    private function requestWithCurl(string $url, array $headers): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new \RuntimeException('Unable to initialize HTTP request.');
        }

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => (int) $this->config->get('http.connect_timeout', 5),
            CURLOPT_TIMEOUT => (int) $this->config->get('http.timeout', 15),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_ENCODING => '',
        ];

        if (defined('CURL_HTTP_VERSION_1_1')) {
            $options[CURLOPT_HTTP_VERSION] = CURL_HTTP_VERSION_1_1;
        }

        curl_setopt_array($ch, $options);

        $body = curl_exec($ch);
        if ($body === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new \RuntimeException('Remote service request failed: ' . $error);
        }

        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        return [$status, $body];
    }

    /** @param list<string> $headers @return array{0:int,1:string} */
    private function requestWithStreams(string $url, array $headers): array
    {
        if (!filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOL)) {
            throw new \RuntimeException('Enable PHP cURL or allow_url_fopen for remote requests.');
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => implode("\r\n", $headers),
                'timeout' => (int) $this->config->get('http.timeout', 15),
                'ignore_errors' => true,
                'follow_location' => 1,
                'max_redirects' => 3,
            ],
        ]);

        $body = @file_get_contents($url, false, $context);
        if ($body === false) {
            $lastError = error_get_last();
            throw new \RuntimeException('Remote service request failed: ' . ($lastError['message'] ?? 'unknown error'));
        }

        $status = $this->statusFromHeaders($http_response_header ?? []);
        return [$status, $body];
    }

    /** @param list<string> $headers */
    private function statusFromHeaders(array $headers): int
    {
        $status = 0;
        foreach ($headers as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})\b/i', $header, $matches) === 1) {
                $status = (int) $matches[1];
            }
        }

        return $status;
    }
}
