<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai;

use Codechap\Yii3Ai\Exception\HttpException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * PSR-18 based HTTP transport for AI service communication.
 */
final class HttpTransport implements HttpTransportInterface
{
    public function __construct(
        private readonly ClientInterface $httpClient,
        private readonly RequestFactoryInterface $requestFactory,
        private readonly StreamFactoryInterface $streamFactory,
    ) {
    }

    public function postJson(string $url, array $headers, array $data): array
    {
        $json = json_encode(
            array_filter($data, static fn(mixed $value): bool => $value !== null),
            JSON_THROW_ON_ERROR,
        );

        $request = $this->requestFactory->createRequest('POST', $url)
            ->withBody($this->streamFactory->createStream($json));

        $request = $this->applyHeaders($request, $headers);

        return $this->send($request);
    }

    public function getJson(string $url, array $headers): array
    {
        $request = $this->requestFactory->createRequest('GET', $url);
        $request = $this->applyHeaders($request, $headers);

        return $this->send($request);
    }

    /**
     * @param array<string, string> $headers
     */
    private function applyHeaders(RequestInterface $request, array $headers): RequestInterface
    {
        if (!isset($headers['Content-Type'])) {
            $headers['Content-Type'] = 'application/json';
        }

        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        return $request;
    }

    /**
     * @return array<string, mixed>
     */
    private function send(RequestInterface $request): array
    {
        try {
            $response = $this->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface $e) {
            throw new HttpException(0, 'HTTP request failed: ' . $e->getMessage(), 0, $e);
        }

        $statusCode = $response->getStatusCode();
        $body = (string) $response->getBody();

        if ($statusCode !== 200) {
            throw new HttpException(
                $statusCode,
                sprintf('HTTP %d: %s', $statusCode, $body),
            );
        }

        $decoded = json_decode($body, true);

        if (!is_array($decoded)) {
            throw new HttpException($statusCode, 'Failed to decode JSON response.');
        }

        return $decoded;
    }
}
