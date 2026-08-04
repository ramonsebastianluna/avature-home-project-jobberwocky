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
}
