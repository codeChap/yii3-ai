<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service;

use Codechap\Yii3Ai\HttpTransportInterface;
use Codechap\Yii3Ai\JsonExtractor;
use Codechap\Yii3Ai\Prompt;
use Codechap\Yii3Ai\Service\Concerns\HasStop;
use Codechap\Yii3Ai\Service\Concerns\HasTopP;

/**
 * Anthropic (Claude) chat completions service.
 */
final class AnthropicService extends AbstractAiService
{
    use HasStop;
    use HasTopP;

    private const SERVICE_TYPE = 'anthropic';
    private const API_VERSION = '2023-06-01';

    protected ?float $topK = null;

    public function __construct(
        string $apiKey,
        HttpTransportInterface $httpTransport,
        string $baseUrl = 'https://api.anthropic.com/v1/',
    ) {
        parent::__construct($apiKey, $httpTransport, $baseUrl, 'claude-opus-5');

        // Claude Opus 5 and later think by default, and max_tokens caps thinking plus
        // response text, so the default needs headroom to avoid truncated answers.
        $this->maxTokens = 16000;
        $this->systemPrompt = 'You are Claude, a helpful AI assistant.';
    }

    public function withTopK(float $topK): static
    {
        return $this->cloneWith('topK', $topK);
    }

    public function query(string|array $prompts): string|array
    {
        Prompt::validate($prompts);

        $text = $this->executeQuery($prompts)['content'][0]['text'] ?? '';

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
        return $this->httpTransport->postJson(
            $this->baseUrl . 'messages',
            [
                'Content-Type' => 'application/json',
                'x-api-key' => $this->apiKey,
                'anthropic-version' => self::API_VERSION,
            ],
            [
                'messages' => Prompt::formatChatMessages($prompts),
                'system' => $this->systemPrompt,
                'model' => $this->model,
                'max_tokens' => $this->maxTokens,
                'temperature' => $this->temperature,
                'top_p' => $this->topP,
                'top_k' => $this->topK,
                'stop' => $this->stop,
            ],
        );
    }
}
