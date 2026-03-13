<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service;

use Codechap\Yii3Ai\AiServiceInterface;
use Codechap\Yii3Ai\HttpTransportInterface;
use Codechap\Yii3Ai\Prompt;
use InvalidArgumentException;

/**
 * OpenAI chat completions service.
 */
final class OpenAiService implements AiServiceInterface
{
    private string $model = 'gpt-4o';
    private string $systemPrompt = 'You are a helpful assistant.';
    private ?float $temperature = null;
    private ?int $maxTokens = null;
    private bool $json = false;
    private ?float $frequencyPenalty = null;
    private ?float $presencePenalty = null;
    private ?int $n = null;
    private ?int $seed = null;
    private ?float $topP = null;
    private ?string $user = null;
    private ?string $reasoningEffort = null;
    /** @var array<mixed>|null */
    private ?array $tools = null;
    private mixed $toolChoice = null;
    /** @var array<mixed>|null */
    private ?array $responseFormat = null;
    /** @var list<string>|null */
    private ?array $stop = null;
    public function __construct(
        private readonly string $apiKey,
        private readonly HttpTransportInterface $httpTransport,
        private readonly string $baseUrl = 'https://api.openai.com/v1/',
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

    public function withFrequencyPenalty(float $penalty): static
    {
        $clone = clone $this;
        $clone->frequencyPenalty = $penalty;

        return $clone;
    }

    public function withPresencePenalty(float $penalty): static
    {
        $clone = clone $this;
        $clone->presencePenalty = $penalty;

        return $clone;
    }

    public function withN(int $n): static
    {
        $clone = clone $this;
        $clone->n = $n;

        return $clone;
    }

    public function withSeed(int $seed): static
    {
        $clone = clone $this;
        $clone->seed = $seed;

        return $clone;
    }

    public function withTopP(float $topP): static
    {
        $clone = clone $this;
        $clone->topP = $topP;

        return $clone;
    }

    public function withUser(string $user): static
    {
        $clone = clone $this;
        $clone->user = $user;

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

    public function withReasoningEffort(string $effort): static
    {
        $clone = clone $this;
        $clone->reasoningEffort = $effort;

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

    /**
     * @param array<mixed> $format
     */
    public function withResponseFormat(array $format): static
    {
        $clone = clone $this;
        $clone->responseFormat = $format;

        return $clone;
    }

    public function query(string|array $prompts): string|array
    {
        Prompt::validate($prompts);

        $response = $this->executeQuery($prompts);

        return $response['choices'][0]['message']['content'] ?? '';
    }

    public function queryAll(string|array $prompts): array
    {
        Prompt::validate($prompts);

        $response = $this->executeQuery($prompts);
        $content = [];

        foreach ($response['choices'] ?? [] as $choice) {
            if (isset($choice['message']['content'])) {
                $content[] = $choice['message']['content'];
            }
        }

        return $content;
    }

    /**
     * @param string|array<mixed> $prompts
     *
     * @return array<string, mixed>
     */
    private function executeQuery(string|array $prompts): array
    {
        $messages = Prompt::formatChatMessages($prompts, $this->systemPrompt);

        $responseFormat = $this->responseFormat;
        if ($responseFormat === null && $this->json) {
            $responseFormat = ['type' => 'json_object'];
        }

        $data = [
            'messages' => $messages,
            'model' => $this->model,
            'frequency_penalty' => $this->frequencyPenalty,
            'max_tokens' => $this->maxTokens,
            'n' => $this->n,
            'presence_penalty' => $this->presencePenalty,
            'response_format' => $responseFormat,
            'seed' => $this->seed,
            'stop' => $this->stop,
            'temperature' => $this->temperature,
            'tool_choice' => $this->toolChoice,
            'tools' => $this->tools,
            'top_p' => $this->topP,
            'user' => $this->user,
            'reasoning_effort' => $this->reasoningEffort,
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
