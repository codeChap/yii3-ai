<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service;

use Codechap\Yii3Ai\AiServiceInterface;
use Codechap\Yii3Ai\HttpTransportInterface;
use Codechap\Yii3Ai\JsonExtractor;
use Codechap\Yii3Ai\Prompt;
use InvalidArgumentException;

/**
 * xAI (Grok) chat completions service.
 *
 * Supports tool calls and live search with citations.
 */
final class XaiService implements AiServiceInterface
{
    private const SERVICE_TYPE = 'xai';

    private string $model = 'grok-4-1-fast-non-reasoning';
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
    /** @var array<mixed>|null */
    private ?array $tools = null;
    private mixed $toolChoice = null;
    /** @var array<mixed>|null */
    private ?array $searchParameters = null;
    /** @var list<string>|null */
    private ?array $stop = null;

    public function __construct(
        private readonly string $apiKey,
        private readonly HttpTransportInterface $httpTransport,
        private readonly string $baseUrl = 'https://api.x.ai/v1/',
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
     * @param array{mode?: string, return_citations?: bool} $searchParameters
     */
    public function withSearchParameters(array $searchParameters): static
    {
        $clone = clone $this;
        $clone->searchParameters = $searchParameters;

        return $clone;
    }

    public function query(string|array $prompts): string|array
    {
        Prompt::validate($prompts);

        $response = $this->executeQuery($prompts);

        return $this->extractFirstResponse($response);
    }

    public function queryAll(string|array $prompts): array
    {
        Prompt::validate($prompts);

        $response = $this->executeQuery($prompts);

        return $this->extractAllResponses($response);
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
            'frequency_penalty' => $this->frequencyPenalty,
            'max_tokens' => $this->maxTokens,
            'n' => $this->n,
            'presence_penalty' => $this->presencePenalty,
            'seed' => $this->seed,
            'stop' => $this->stop,
            'temperature' => $this->temperature,
            'tool_choice' => $this->toolChoice,
            'tools' => $this->tools,
            'top_p' => $this->topP,
            'user' => $this->user,
            'search_parameters' => $this->searchParameters,
        ];

        return $this->httpTransport->postJson(
            $this->baseUrl . 'chat/completions',
            $this->headers(),
            $data,
        );
    }

    /**
     * @param array<string, mixed> $response
     *
     * @return string|array<mixed>
     */
    private function extractFirstResponse(array $response): string|array
    {
        if (isset($response['choices'][0]['message']['tool_calls'])) {
            return $this->formatToolCalls($response['choices'][0]['message']['tool_calls'])[0];
        }

        $text = $response['choices'][0]['message']['content'] ?? '';

        if (isset($response['citations']) && $response['citations'] !== []) {
            return [
                'content' => $text,
                'citations' => $response['citations'],
                'num_sources_used' => $response['usage']['num_sources_used'] ?? null,
            ];
        }

        if ($this->json) {
            return JsonExtractor::extractOrFail($text, self::SERVICE_TYPE);
        }

        return $text;
    }

    /**
     * @param array<string, mixed> $response
     *
     * @return array<mixed>
     */
    private function extractAllResponses(array $response): array
    {
        if (isset($response['choices'][0]['message']['tool_calls'])) {
            return [$this->formatToolCalls($response['choices'][0]['message']['tool_calls'])];
        }

        if (isset($response['citations']) && $response['citations'] !== []) {
            $results = [];

            foreach ($response['choices'] ?? [] as $choice) {
                $results[] = [
                    'content' => $choice['message']['content'] ?? '',
                    'citations' => $response['citations'],
                    'num_sources_used' => $response['usage']['num_sources_used'] ?? null,
                ];
            }

            return $results;
        }

        if ($this->json) {
            $results = [];

            foreach ($response['choices'] ?? [] as $choice) {
                $results[] = JsonExtractor::extractOrFail($choice['message']['content'] ?? '', self::SERVICE_TYPE);
            }

            return $results;
        }

        return array_map(
            static fn(array $choice): string => $choice['message']['content'] ?? '',
            $response['choices'] ?? [],
        );
    }

    /**
     * @param array<int, array<string, mixed>> $toolCalls
     *
     * @return list<array{id: string, type: string, function: array{name: string, arguments: mixed}}>
     */
    private function formatToolCalls(array $toolCalls): array
    {
        $results = [];

        foreach ($toolCalls as $call) {
            $results[] = [
                'id' => $call['id'],
                'type' => $call['type'],
                'function' => [
                    'name' => $call['function']['name'],
                    'arguments' => json_decode($call['function']['arguments'], true),
                ],
            ];
        }

        return $results;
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
