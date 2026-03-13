<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service;

use Codechap\Yii3Ai\AiServiceInterface;
use Codechap\Yii3Ai\Exception\AiException;
use Codechap\Yii3Ai\HttpTransportInterface;
use Codechap\Yii3Ai\JsonExtractor;
use Codechap\Yii3Ai\Prompt;
use InvalidArgumentException;

/**
 * Google Generative AI (Gemini) service.
 */
final class GoogleService implements AiServiceInterface
{
    private const SERVICE_TYPE = 'google';

    private string $model = 'gemini-2.5-flash';
    private string $systemPrompt = 'You are a helpful assistant.';
    private ?float $temperature = null;
    private ?int $maxTokens = null;
    private bool $json = false;
    private ?float $topP = null;
    private ?int $topK = null;
    private ?int $maxOutputTokens = null;
    /** @var list<string>|null */
    private ?array $stopSequences = null;
    /** @var array<mixed>|null */
    private ?array $tools = null;
    private mixed $toolConfig = null;

    public function __construct(
        private readonly string $apiKey,
        private readonly HttpTransportInterface $httpTransport,
        private readonly string $baseUrl = 'https://generativelanguage.googleapis.com/v1beta/models/',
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

    public function withTopK(int $topK): static
    {
        $clone = clone $this;
        $clone->topK = $topK;

        return $clone;
    }

    public function withMaxOutputTokens(int $maxOutputTokens): static
    {
        $clone = clone $this;
        $clone->maxOutputTokens = $maxOutputTokens;

        return $clone;
    }

    /**
     * @param list<string> $stopSequences
     */
    public function withStopSequences(array $stopSequences): static
    {
        $clone = clone $this;
        $clone->stopSequences = $stopSequences;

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

        return $this->extractFirstResponse($response);
    }

    public function queryAll(string|array $prompts): array
    {
        Prompt::validate($prompts);

        $response = $this->executeQuery($prompts);

        return $this->extractAllResponses($response);
    }

    /**
     * Retrieve available models from the Google AI API.
     *
     * @return array<mixed>
     */
    public function models(): array
    {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models?key=' . trim($this->apiKey);
        $response = $this->httpTransport->getJson($url, ['Content-Type' => 'application/json']);

        return $response['models'] ?? [];
    }

    /**
     * @param string|array<mixed> $prompts
     *
     * @return array<string, mixed>
     */
    private function executeQuery(string|array $prompts): array
    {
        $contents = $this->formatContents($prompts);

        $generationConfig = array_filter([
            'temperature' => $this->temperature,
            'topP' => $this->topP,
            'topK' => $this->topK,
            'maxOutputTokens' => $this->maxOutputTokens ?? $this->maxTokens,
            'stopSequences' => $this->stopSequences,
            'responseMimeType' => $this->json ? 'application/json' : null,
        ], static fn(mixed $value): bool => $value !== null);

        $data = [
            'contents' => $contents,
            'generationConfig' => $generationConfig !== [] ? $generationConfig : null,
            'tools' => $this->tools,
            'toolConfig' => $this->toolConfig,
        ];

        $url = rtrim($this->baseUrl, '/') . '/' . $this->model . ':generateContent?key=' . trim($this->apiKey);

        return $this->httpTransport->postJson($url, ['Content-Type' => 'application/json'], $data);
    }

    /**
     * @param array<string, mixed> $response
     *
     * @return string|array<mixed>
     */
    private function extractFirstResponse(array $response): string|array
    {
        if (isset($response['promptFeedback']['blockReason'])) {
            throw new AiException(self::SERVICE_TYPE, 'Prompt was blocked: ' . $response['promptFeedback']['blockReason']);
        }

        if (!isset($response['candidates'][0])) {
            if (isset($response['error']['message'])) {
                throw new AiException(self::SERVICE_TYPE, 'Google API Error: ' . $response['error']['message']);
            }

            throw new AiException(self::SERVICE_TYPE, 'Invalid response structure: No candidates found.');
        }

        $candidate = $response['candidates'][0];
        $part = $candidate['content']['parts'][0] ?? null;

        if ($part === null) {
            if (($candidate['finishReason'] ?? '') === 'STOP') {
                return '';
            }

            throw new AiException(self::SERVICE_TYPE, 'Invalid response: No content parts found.');
        }

        if (isset($part['functionCall'])) {
            return $this->formatFunctionCall($part['functionCall']);
        }

        $text = $part['text'] ?? '';

        if ($this->json) {
            return $this->extractJsonWithFallback($text);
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
        if (isset($response['promptFeedback']['blockReason'])) {
            throw new AiException(self::SERVICE_TYPE, 'Prompt was blocked: ' . $response['promptFeedback']['blockReason']);
        }

        if (!isset($response['candidates']) || !is_array($response['candidates'])) {
            if (isset($response['error']['message'])) {
                throw new AiException(self::SERVICE_TYPE, 'Google API Error: ' . $response['error']['message']);
            }

            return [];
        }

        $results = [];

        foreach ($response['candidates'] as $candidate) {
            $part = $candidate['content']['parts'][0] ?? null;

            if ($part === null) {
                if (($candidate['finishReason'] ?? null) === 'STOP') {
                    $results[] = '';

                    continue;
                }

                continue;
            }

            if (isset($part['functionCall'])) {
                $results[] = $this->formatFunctionCall($part['functionCall']);
            } elseif (isset($part['text'])) {
                if ($this->json) {
                    $results[] = $this->extractJsonWithFallback($part['text']);
                } else {
                    $results[] = $part['text'];
                }
            }
        }

        return $results;
    }

    /**
     * Extract JSON from text with a raw json_decode fallback.
     *
     * @return string|array<mixed>
     */
    private function extractJsonWithFallback(string $text): string|array
    {
        $extracted = JsonExtractor::extract($text);

        if ($extracted !== null) {
            return json_encode($extracted, JSON_THROW_ON_ERROR);
        }

        try {
            return json_decode($text, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new AiException(self::SERVICE_TYPE, 'Response does not contain valid JSON.');
        }
    }

    /**
     * @param string|array<mixed> $prompts
     *
     * @return list<array{role: string, parts: list<array{text: string}>}>
     */
    private function formatContents(string|array $prompts): array
    {
        $contents = [];
        $isFirstUser = true;

        if (is_string($prompts)) {
            $prompts = [['role' => 'user', 'content' => $prompts]];
        }

        foreach ($prompts as $message) {
            $role = $message['role'] ?? 'user';
            $content = $message['content'] ?? '';
            $googleRole = ($role === 'assistant' || $role === 'model') ? 'model' : 'user';

            if ($googleRole === 'user' && $isFirstUser && $this->systemPrompt !== '') {
                $content = $this->systemPrompt . "\n\n" . $content;
                $isFirstUser = false;
            }

            $contents[] = [
                'role' => $googleRole,
                'parts' => [['text' => $content]],
            ];
        }

        return $contents;
    }

    /**
     * @param array{name: string, args: array<mixed>} $functionCall
     *
     * @return array{type: string, function: array{name: string, arguments: array<mixed>}}
     */
    private function formatFunctionCall(array $functionCall): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => $functionCall['name'],
                'arguments' => $functionCall['args'],
            ],
        ];
    }
}
