<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service;

use Codechap\Yii3Ai\AiServiceInterface;
use Codechap\Yii3Ai\HttpTransportInterface;
use InvalidArgumentException;

/**
 * Shared immutable configuration and HTTP helpers for AI providers.
 *
 * @internal
 */
abstract class AbstractAiService implements AiServiceInterface
{
    protected string $model;
    protected string $systemPrompt = 'You are a helpful assistant.';
    protected ?float $temperature = null;
    protected ?int $maxTokens = null;
    protected bool $json = false;

    public function __construct(
        protected readonly string $apiKey,
        protected readonly HttpTransportInterface $httpTransport,
        protected readonly string $baseUrl,
        string $model,
    ) {
        if (trim($apiKey) === '') {
            throw new InvalidArgumentException('API key cannot be empty.');
        }

        $this->model = $model;
    }

    public function withModel(string $model): static
    {
        return $this->cloneWith('model', $model);
    }

    public function withTemperature(float $temperature): static
    {
        return $this->cloneWith('temperature', $temperature);
    }

    public function withMaxTokens(int $maxTokens): static
    {
        return $this->cloneWith('maxTokens', $maxTokens);
    }

    public function withSystemPrompt(string $systemPrompt): static
    {
        return $this->cloneWith('systemPrompt', $systemPrompt);
    }

    public function withJson(bool $json = true): static
    {
        return $this->cloneWith('json', $json);
    }

    /**
     * @return array<string, string>
     */
    protected function bearerHeaders(): array
    {
        return [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . trim($this->apiKey),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function jsonContentHeaders(): array
    {
        return ['Content-Type' => 'application/json'];
    }

    /**
     * Post to an OpenAI-compatible chat/completions endpoint.
     *
     * @param array<string, mixed> $data
     * @param array<string, string>|null $headers
     *
     * @return array<string, mixed>
     */
    protected function postChatCompletions(array $data, ?array $headers = null): array
    {
        return $this->httpTransport->postJson(
            $this->baseUrl . 'chat/completions',
            $headers ?? $this->bearerHeaders(),
            $data,
        );
    }

    /**
     * @return static
     */
    protected function cloneWith(string $property, mixed $value): static
    {
        $clone = clone $this;
        $clone->{$property} = $value;

        return $clone;
    }
}
