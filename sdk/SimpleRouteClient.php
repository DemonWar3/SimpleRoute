<?php

declare(strict_types=1);

namespace SimpleRoute\Sdk;

final class SimpleRouteClient
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly int $timeout = 20
    ) {
    }

    /** @param array{vehicle?:string,payment?:string} $options @return array<string, mixed> */
    public function route(string $from, string $to, array $options = []): array
    {
        return $this->request('/api/route.php', [
            'from' => $from,
            'to' => $to,
            'vehicle' => (string) ($options['vehicle'] ?? '2AxlesAuto'),
            'payment' => (string) ($options['payment'] ?? 'tag'),
        ]);
    }

    /** @return array<string, mixed> */
    public function geocode(string $query): array
    {
        return $this->request('/api/geocode.php?q=' . rawurlencode($query));
    }

    /** @return array<string, mixed> */
    public function search(string $query, string $language = 'en', int $limit = 6): array
    {
        $params = http_build_query([
            'q' => $query,
            'lang' => $language,
            'limit' => max(1, min($limit, 8)),
        ]);
        return $this->request('/api/search.php?' . $params);
    }

    /** @return array<string, mixed> */
    private function request(string $path, ?array $body = null): array
    {
        $url = rtrim($this->baseUrl, '/') . $path;
        $payload = $body === null ? null : json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if (function_exists('curl_init')) {
            [$status, $response] = $this->curlRequest($url, $payload);
        } else {
            [$status, $response] = $this->streamRequest($url, $payload);
        }

        $decoded = json_decode($response, true);
        if (!is_array($decoded)) throw new \RuntimeException('SimpleRoute returned invalid JSON.');
        if ($status >= 400 || ($decoded['ok'] ?? true) === false) {
            throw new \RuntimeException((string) ($decoded['error'] ?? 'SimpleRoute request failed.'));
        }
        return $decoded;
    }

    /** @return array{0:int,1:string} */
    private function curlRequest(string $url, ?string $payload): array
    {
        $ch = curl_init($url);
        if ($ch === false) throw new \RuntimeException('Unable to initialize request.');
        $headers = ['Accept: application/json'];
        $options = [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $this->timeout];
        if ($payload !== null) {
            $headers[] = 'Content-Type: application/json';
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = $payload;
        }
        $options[CURLOPT_HTTPHEADER] = $headers;
        curl_setopt_array($ch, $options);
        $response = curl_exec($ch);
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new \RuntimeException($error);
        }
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return [$status, $response];
    }

    /** @return array{0:int,1:string} */
    private function streamRequest(string $url, ?string $payload): array
    {
        if (!filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOL)) {
            throw new \RuntimeException('Enable PHP cURL or allow_url_fopen.');
        }
        $headers = ['Accept: application/json'];
        $method = 'GET';
        if ($payload !== null) {
            $method = 'POST';
            $headers[] = 'Content-Type: application/json';
        }
        $context = stream_context_create(['http' => [
            'method' => $method,
            'header' => implode("\r\n", $headers),
            'content' => $payload ?? '',
            'timeout' => $this->timeout,
            'ignore_errors' => true,
        ]]);
        $response = @file_get_contents($url, false, $context);
        if ($response === false) {
            $lastError = error_get_last();
            throw new \RuntimeException($lastError['message'] ?? 'Request failed.');
        }
        $status = 0;
        foreach ($http_response_header ?? [] as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})\b/i', $header, $matches) === 1) {
                $status = (int) $matches[1];
                break;
            }
        }
        return [$status, $response];
    }
}
