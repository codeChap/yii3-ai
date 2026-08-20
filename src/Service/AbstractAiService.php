<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service;

use Codechap\Yii3Ai\AiServiceInterface;
use Codechap\Yii3Ai\HttpTransportInterface;
use Codechap\Yii3Ai\Prompt;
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

    public function query(string|array $prompts): string|array
    {
        Prompt::validate($prompts);

        return $this->extractFirst($this->executeQuery($prompts));
    }

    public function queryAll(string|array $prompts): array
    {
        Prompt::validate($prompts);

        return $this->extractAll($this->executeQuery($prompts));
    }

    /**
     * Send the provider request for the given prompts.
     *
     * @param string|array<mixed> $prompts
     *
     * @return array<string, mixed> Decoded provider response.
     */
    abstract protected function executeQuery(string|array $prompts): array;

    /**
     * Extract the first result from the provider response.
     *
     * @param array<string, mixed> $response
     *
     * @return string|array<mixed>
     */
    abstract protected function extractFirst(array $response): string|array;

    /**
     * Extract all results from the provider response.
     *
     * @param array<string, mixed> $response
     *
     * @return array<mixed>
     */
    abstract protected function extractAll(array $response): array;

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
     * Post an OpenAI-compatible chat/completions request.
     *
     * Extra $options are merged on top of the shared message envelope and may
     * override the default keys.
     *
     * @param string|array<mixed> $prompts
     * @param array<string, mixed> $options
     * @param array<string, string>|null $headers
     *
     * @return array<string, mixed>
     */
    protected function chatCompletionRequest(
        string|array $prompts,
        array $options = [],
        ?array $headers = null,
    ): array {
        return $this->httpTransport->postJson(
            $this->baseUrl . 'chat/completions',
            $headers ?? $this->bearerHeaders(),
            [
                'messages' => Prompt::formatChatMessages($prompts, $this->systemPrompt),
                'model' => $this->model,
                'temperature' => $this->temperature,
                'max_tokens' => $this->maxTokens,
                ...$options,
            ],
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
