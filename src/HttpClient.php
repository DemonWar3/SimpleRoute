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
        return $this->requestJson('GET', $url, null, $headers);
    }

    /** @param array<string, mixed> $payload @return array<string, mixed>|list<mixed> */
    public function postJson(string $url, array $payload, array $headers = []): array
    {
        return $this->requestJson('POST', $url, $payload, $headers);
    }

    /** @param array<string, scalar> $fields @return array<string, mixed>|list<mixed> */
    public function postFormJson(string $url, array $fields, array $headers = []): array
    {
        $body = http_build_query($fields, '', '&', PHP_QUERY_RFC3986);
        $requestHeaders = array_merge(['Content-Type: application/x-www-form-urlencoded; charset=UTF-8'], $headers);
        return $this->requestJsonBody('POST', $url, $body, $requestHeaders);
    }

    /** @param array<string, mixed>|null $payload @return array<string, mixed>|list<mixed> */
    private function requestJson(string $method, string $url, ?array $payload, array $headers): array
    {
        $userAgent = (string) $this->config->get('http.user_agent', 'SimpleRoute/1.0');
        $requestHeaders = array_merge([
            'Accept: application/json',
            'User-Agent: ' . $userAgent,
        ], $headers);

        $body = null;
        if ($payload !== null) {
            $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($body === false) {
                throw new \RuntimeException('Unable to encode JSON request body.');
            }
            $requestHeaders[] = 'Content-Type: application/json';
        }

        return $this->requestJsonBody($method, $url, $body, $requestHeaders);
    }

    /** @return array<string, mixed>|list<mixed> */
    private function requestJsonBody(string $method, string $url, ?string $body, array $requestHeaders): array
    {
        $userAgent = (string) $this->config->get('http.user_agent', 'SimpleRoute/1.0');
        $hasUserAgent = false;
        $hasAccept = false;
        foreach ($requestHeaders as $header) {
            $hasUserAgent = $hasUserAgent || str_starts_with(strtolower($header), 'user-agent:');
            $hasAccept = $hasAccept || str_starts_with(strtolower($header), 'accept:');
        }
        if (!$hasAccept) {
            $requestHeaders[] = 'Accept: application/json';
        }
        if (!$hasUserAgent) {
            $requestHeaders[] = 'User-Agent: ' . $userAgent;
        }

        $attempts = 2;
        $lastError = null;

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                if (function_exists('curl_init')) {
                    [$status, $responseBody] = $this->requestWithCurl($method, $url, $requestHeaders, $body);
                } else {
                    [$status, $responseBody] = $this->requestWithStreams($method, $url, $requestHeaders, $body);
                }

                if ($status >= 200 && $status < 300) {
                    $decoded = json_decode($responseBody, true);
                    if (!is_array($decoded)) {
                        throw new \RuntimeException('Remote service returned invalid JSON.');
                    }
                    return $decoded;
                }

                $message = $this->extractRemoteError($responseBody) ?: ('Remote service returned HTTP ' . $status . '.');
                if (!$this->isTransientStatus($status) || $attempt === $attempts) {
                    throw new \RuntimeException($message);
                }

                $lastError = new \RuntimeException($message);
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

    private function extractRemoteError(string $body): ?string
    {
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            return null;
        }

        foreach (['message', 'error', 'value'] as $key) {
            if (isset($decoded[$key]) && is_string($decoded[$key]) && trim($decoded[$key]) !== '') {
                return trim($decoded[$key]);
            }
        }

        return null;
    }

    private function isTransientStatus(int $status): bool
    {
        return in_array($status, [408, 425, 429, 500, 502, 503, 504], true);
    }

    /** @param list<string> $headers @return array{0:int,1:string} */
    private function requestWithCurl(string $method, string $url, array $headers, ?string $body): array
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
            CURLOPT_CUSTOMREQUEST => $method,
        ];

        if ($body !== null) {
            $options[CURLOPT_POSTFIELDS] = $body;
        }

        if (defined('CURL_HTTP_VERSION_1_1')) {
            $options[CURLOPT_HTTP_VERSION] = CURL_HTTP_VERSION_1_1;
        }

        curl_setopt_array($ch, $options);

        $responseBody = curl_exec($ch);
        if ($responseBody === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new \RuntimeException('Remote service request failed: ' . $error);
        }

        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        return [$status, $responseBody];
    }

    /** @param list<string> $headers @return array{0:int,1:string} */
    private function requestWithStreams(string $method, string $url, array $headers, ?string $body): array
    {
        if (!filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOL)) {
            throw new \RuntimeException('Enable PHP cURL or allow_url_fopen for remote requests.');
        }

        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers),
                'content' => $body ?? '',
                'timeout' => (int) $this->config->get('http.timeout', 15),
                'ignore_errors' => true,
                'follow_location' => 1,
                'max_redirects' => 3,
            ],
        ]);

        $responseBody = @file_get_contents($url, false, $context);
        if ($responseBody === false) {
            $lastError = error_get_last();
            throw new \RuntimeException('Remote service request failed: ' . ($lastError['message'] ?? 'unknown error'));
        }

        $status = $this->statusFromHeaders($http_response_header ?? []);
        return [$status, $responseBody];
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
