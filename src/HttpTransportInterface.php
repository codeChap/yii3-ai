<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai;

/**
 * Transport for JSON-based HTTP API communication.
 */
interface HttpTransportInterface
{
    /**
     * Send a POST request with a JSON body and return the decoded response.
     *
     * Null values in $data are filtered out before encoding.
     *
     * @param array<string, string> $headers
     * @param array<string, mixed> $data
     *
     * @throws Exception\HttpException
     *
     * @return array<string, mixed>
     */
    public function postJson(string $url, array $headers, array $data): array;

    /**
     * Send a GET request and return the decoded JSON response.
     *
     * @param array<string, string> $headers
     *
     * @throws Exception\HttpException
     *
     * @return array<string, mixed>
     */
    public function getJson(string $url, array $headers): array;
}
