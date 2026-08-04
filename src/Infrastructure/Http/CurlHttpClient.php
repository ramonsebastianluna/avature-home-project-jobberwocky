<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use RuntimeException;

class CurlHttpClient implements HttpClientInterface
{
    private int $timeout;

    public function __construct(int $timeout = 5)
    {
        $this->timeout = $timeout;
    }

    public function get(string $url): string
    {
        $ch = curl_init();
        if ($ch === false) {
            throw new RuntimeException('Failed to initialize cURL handle.');
        }

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
            ],
        ]);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        $statusCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || $error !== '') {
            throw new RuntimeException('HTTP request failed: ' . ($error !== '' ? $error : 'Unknown error'));
        }

        if ($statusCode < 200 || $statusCode >= 300) {
            throw new RuntimeException("HTTP request failed with status code: {$statusCode}");
        }

        return (string)$response;
    }
}
