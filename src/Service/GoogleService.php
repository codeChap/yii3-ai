<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service;

use Codechap\Yii3Ai\HttpTransportInterface;
use Codechap\Yii3Ai\Prompt;
use Codechap\Yii3Ai\Service\Concerns\HasTools;
use Codechap\Yii3Ai\Service\Concerns\HasTopP;
use Codechap\Yii3Ai\Service\Support\GeminiResponse;

/**
 * Google Generative AI (Gemini) service.
 */
final class GoogleService extends AbstractAiService
{
    use HasTools;
    use HasTopP;

    protected ?int $topK = null;
    protected ?int $maxOutputTokens = null;
    /** @var list<string>|null */
    protected ?array $stopSequences = null;
    protected mixed $toolConfig = null;

    public function __construct(
        string $apiKey,
        HttpTransportInterface $httpTransport,
        string $baseUrl = 'https://generativelanguage.googleapis.com/v1beta/models/',
    ) {
        parent::__construct($apiKey, $httpTransport, $baseUrl, 'gemini-3.6-flash');
    }

    public function withTopK(int $topK): static
    {
        return $this->cloneWith('topK', $topK);
    }

    public function withMaxOutputTokens(int $maxOutputTokens): static
    {
        return $this->cloneWith('maxOutputTokens', $maxOutputTokens);
    }

    /**
     * @param list<string> $stopSequences
     */
    public function withStopSequences(array $stopSequences): static
    {
        return $this->cloneWith('stopSequences', $stopSequences);
    }

    public function query(string|array $prompts): string|array
    {
        Prompt::validate($prompts);

        return GeminiResponse::first($this->executeQuery($prompts), $this->json);
    }

    public function queryAll(string|array $prompts): array
    {
        Prompt::validate($prompts);

        return GeminiResponse::all($this->executeQuery($prompts), $this->json);
    }

    /**
     * Retrieve available models from the Google AI API.
     *
     * @return array<mixed>
     */
    public function models(): array
    {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models?key=' . trim($this->apiKey);
        $response = $this->httpTransport->getJson($url, $this->jsonContentHeaders());

        return $response['models'] ?? [];
    }

    /**
     * @param string|array<mixed> $prompts
     *
     * @return array<string, mixed>
     */
    private function executeQuery(string|array $prompts): array
    {
        $generationConfig = array_filter([
            'temperature' => $this->temperature,
            'topP' => $this->topP,
            'topK' => $this->topK,
            'maxOutputTokens' => $this->maxOutputTokens ?? $this->maxTokens,
            'stopSequences' => $this->stopSequences,
            'responseMimeType' => $this->json ? 'application/json' : null,
        ], static fn(mixed $value): bool => $value !== null);

        $url = rtrim($this->baseUrl, '/') . '/' . $this->model . ':generateContent?key=' . trim($this->apiKey);

        return $this->httpTransport->postJson(
            $url,
            $this->jsonContentHeaders(),
            [
                'contents' => $this->formatContents($prompts),
                'generationConfig' => $generationConfig !== [] ? $generationConfig : null,
                'tools' => $this->tools,
                'toolConfig' => $this->toolConfig,
            ],
        );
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
}
