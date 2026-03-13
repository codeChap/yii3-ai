<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service;

use Codechap\Yii3Ai\AiServiceInterface;
use Codechap\Yii3Ai\HttpTransportInterface;
use Codechap\Yii3Ai\JsonExtractor;
use Codechap\Yii3Ai\Prompt;
use InvalidArgumentException;

/**
 * Mistral AI chat completions service.
 */
final class MistralService implements AiServiceInterface
{
    private const SERVICE_TYPE = 'mistral';

    private string $model = 'mistral-small-latest';
    private string $systemPrompt = 'You are a helpful assistant.';
    private ?float $temperature = null;
    private ?int $maxTokens = null;
    private bool $json = false;
    private ?float $topP = null;
    private ?bool $safeMode = null;
    /** @var array<mixed>|null */
    private ?array $tools = null;
    /** @var list<string>|null */
    private ?array $stop = null;

    public function __construct(
        private readonly string $apiKey,
        private readonly HttpTransportInterface $httpTransport,
        private readonly string $baseUrl = 'https://api.mistral.ai/v1/',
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

    public function withSafeMode(bool $safeMode): static
    {
        $clone = clone $this;
        $clone->safeMode = $safeMode;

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

    /**
     * @param array<mixed> $tools
     */
    public function withTools(array $tools): static
    {
        $clone = clone $this;
        $clone->tools = $tools;

        return $clone;
    }

    public function query(string|array $prompts): string|array
    {
        Prompt::validate($prompts);

        $response = $this->executeQuery($prompts);
        $text = $response['choices'][0]['message']['content'] ?? '';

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

            foreach ($response['choices'] ?? [] as $choice) {
                $results[] = JsonExtractor::extractOrFail($choice['message']['content'] ?? '', self::SERVICE_TYPE);
            }

            return $results;
        }

        $content = [];

        foreach ($response['choices'] ?? [] as $choice) {
            if (isset($choice['message']['content'])) {
                $content[] = $choice['message']['content'];
            }
        }

        return $content;
    }

    /**
     * Retrieve available models from the Mistral API.
     *
     * @return array<mixed>
     */
    public function models(?string $column = null): array
    {
        $response = $this->httpTransport->getJson(
            $this->baseUrl . 'models',
            $this->headers(),
        );

        if (!empty($response['data'])) {
            if ($column !== null) {
                return array_column($response['data'], $column);
            }

            return $response['data'];
        }

        return [];
    }

    /**
     * @param string|array<mixed> $prompts
     *
     * @return array<string, mixed>
     */
    private function executeQuery(string|array $prompts): array
    {
        $messages = Prompt::formatChatMessages($prompts, $this->systemPrompt);

        $data = [
            'messages' => $messages,
            'model' => $this->model,
            'temperature' => $this->temperature,
            'top_p' => $this->topP,
            'max_tokens' => $this->maxTokens,
            'safe_mode' => $this->safeMode,
            'tools' => $this->tools,
            'stop' => $this->stop,
        ];

        return $this->httpTransport->postJson(
            $this->baseUrl . 'chat/completions',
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
            'Authorization' => 'Bearer ' . trim($this->apiKey),
        ];
    }
}
