<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use RuntimeException;

interface HttpClientInterface
{
    /**
     * Executes a GET request and returns the response body as a string.
     *
     * @throws RuntimeException on HTTP or connection failure
     */
    public function get(string $url): string;

    /**
     * Executes a POST request and returns array containing status_code and body.
     *
     * @param array<string, string> $headers
     * @return array{status_code: int, body: string}
     * @throws RuntimeException on connection failure
     */
    public function post(string $url, string $body = '', array $headers = []): array;
}
