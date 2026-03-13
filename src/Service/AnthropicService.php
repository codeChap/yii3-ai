<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service;

use Codechap\Yii3Ai\AiServiceInterface;
use Codechap\Yii3Ai\HttpTransportInterface;
use Codechap\Yii3Ai\JsonExtractor;
use Codechap\Yii3Ai\Prompt;
use InvalidArgumentException;

/**
 * Anthropic (Claude) chat completions service.
 */
final class AnthropicService implements AiServiceInterface
{
    private const SERVICE_TYPE = 'anthropic';
    private const API_VERSION = '2023-06-01';

    private string $model = 'claude-sonnet-4-6';
    private string $systemPrompt = 'You are Claude, a helpful AI assistant.';
    private ?float $temperature = null;
    private int $maxTokens = 1024;
    private bool $json = false;
    private ?float $topP = null;
    private ?float $topK = null;
    /** @var list<string>|null */
    private ?array $stop = null;

    public function __construct(
        private readonly string $apiKey,
        private readonly HttpTransportInterface $httpTransport,
        private readonly string $baseUrl = 'https://api.anthropic.com/v1/',
    ) {
        if (trim($apiKey) === '') {
            throw new InvalidArgumentException('API key cannot be empty.');
        }
    }

    public function withModel(string $model): static
    {
        $clone = clone $this;
        $clone->model = $model;

        return $clone;
    }

    public function withTemperature(float $temperature): static
    {
        $clone = clone $this;
        $clone->temperature = $temperature;

        return $clone;
    }

    public function withMaxTokens(int $maxTokens): static
    {
        $clone = clone $this;
        $clone->maxTokens = $maxTokens;

        return $clone;
    }

    public function withSystemPrompt(string $systemPrompt): static
    {
        $clone = clone $this;
        $clone->systemPrompt = $systemPrompt;

        return $clone;
    }

    public function withJson(bool $json = true): static
    {
        $clone = clone $this;
        $clone->json = $json;

        return $clone;
    }

    public function withTopP(float $topP): static
    {
        $clone = clone $this;
        $clone->topP = $topP;

        return $clone;
    }

    public function withTopK(float $topK): static
    {
        $clone = clone $this;
        $clone->topK = $topK;

        return $clone;
    }

    /**
     * @param list<string> $stop
     */
    public function withStop(array $stop): static
    {
        $clone = clone $this;
        $clone->stop = $stop;

        return $clone;
    }

    public function query(string|array $prompts): string|array
    {
        Prompt::validate($prompts);

        $response = $this->executeQuery($prompts);
        $text = $response['content'][0]['text'] ?? '';

        if ($this->json) {
            return JsonExtractor::extractOrFail($text, self::SERVICE_TYPE);
        }

        return $text;
    }

    public function queryAll(string|array $prompts): array
    {
        Prompt::validate($prompts);

        $response = $this->executeQuery($prompts);

        if ($this->json) {
            $results = [];

            foreach ($response['content'] ?? [] as $content) {
                $results[] = JsonExtractor::extractOrFail($content['text'] ?? '', self::SERVICE_TYPE);
            }

            return $results;
        }

        return $response['content'] ?? [];
    }

    /**
     * @param string|array<mixed> $prompts
     *
     * @return array<string, mixed>
     */
    private function executeQuery(string|array $prompts): array
    {
        $messages = Prompt::formatChatMessages($prompts);

        $data = [
            'messages' => $messages,
            'system' => $this->systemPrompt,
            'model' => $this->model,
            'max_tokens' => $this->maxTokens,
            'temperature' => $this->temperature,
            'top_p' => $this->topP,
            'top_k' => $this->topK,
            'stop' => $this->stop,
        ];

        return $this->httpTransport->postJson(
            $this->baseUrl . 'messages',
            $this->headers(),
            $data,
        );
    }

    /**
     * @return array<string, string>
     */
    private function headers(): array
    {
        return [
            'Content-Type' => 'application/json',
            'x-api-key' => $this->apiKey,
            'anthropic-version' => self::API_VERSION,
        ];
    }
}
