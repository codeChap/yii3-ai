<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service;

use Codechap\Yii3Ai\HttpTransportInterface;
use Codechap\Yii3Ai\JsonExtractor;
use Codechap\Yii3Ai\Prompt;
use Codechap\Yii3Ai\Service\Concerns\HasN;
use Codechap\Yii3Ai\Service\Concerns\HasPenalties;
use Codechap\Yii3Ai\Service\Concerns\HasSeed;
use Codechap\Yii3Ai\Service\Concerns\HasStop;
use Codechap\Yii3Ai\Service\Concerns\HasTools;
use Codechap\Yii3Ai\Service\Concerns\HasTopP;
use Codechap\Yii3Ai\Service\Concerns\HasUser;
use Codechap\Yii3Ai\Service\Support\ChatCompletionResponse;
use Codechap\Yii3Ai\Service\Support\ToolCalls;

/**
 * xAI (Grok) chat completions service.
 *
 * Supports tool calls and live search with citations.
 */
final class XaiService extends AbstractAiService
{
    use HasN;
    use HasPenalties;
    use HasSeed;
    use HasStop;
    use HasTools;
    use HasTopP;
    use HasUser;

    private const SERVICE_TYPE = 'xai';

    protected mixed $toolChoice = null;
    /** @var array<mixed>|null */
    protected ?array $searchParameters = null;

    public function __construct(
        string $apiKey,
        HttpTransportInterface $httpTransport,
        string $baseUrl = 'https://api.x.ai/v1/',
    ) {
        parent::__construct($apiKey, $httpTransport, $baseUrl, 'grok-4.5');
    }

    /**
     * @param array{mode?: string, return_citations?: bool} $searchParameters
     */
    public function withSearchParameters(array $searchParameters): static
    {
        return $this->cloneWith('searchParameters', $searchParameters);
    }

    protected function executeQuery(string|array $prompts): array
    {
        return $this->postChatCompletions([
            'messages' => Prompt::formatChatMessages($prompts, $this->systemPrompt),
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
        ]);
    }

    protected function extractFirst(array $response): string|array
    {
        $toolCalls = ChatCompletionResponse::firstToolCalls($response);

        if ($toolCalls !== null) {
            return ToolCalls::format($toolCalls)[0];
        }

        $text = ChatCompletionResponse::firstContent($response);

        if ($this->hasCitations($response)) {
            return $this->citedResult($text, $response);
        }

        if ($this->json) {
            return JsonExtractor::extractOrFail($text, self::SERVICE_TYPE);
        }

        return $text;
    }

    protected function extractAll(array $response): array
    {
        $toolCalls = ChatCompletionResponse::firstToolCalls($response);

        if ($toolCalls !== null) {
            return [ToolCalls::format($toolCalls)];
        }

        if ($this->hasCitations($response)) {
            $results = [];

            foreach ($response['choices'] ?? [] as $choice) {
                $results[] = $this->citedResult($choice['message']['content'] ?? '', $response);
            }

            return $results;
        }

        return ChatCompletionResponse::allContentsOrJson($response, $this->json, self::SERVICE_TYPE);
    }

    /**
     * @param array<string, mixed> $response
     */
    private function hasCitations(array $response): bool
    {
        return isset($response['citations']) && $response['citations'] !== [];
    }

    /**
     * @param array<string, mixed> $response
     *
     * @return array{content: string, citations: mixed, num_sources_used: mixed}
     */
    private function citedResult(string $content, array $response): array
    {
        return [
            'content' => $content,
            'citations' => $response['citations'],
            'num_sources_used' => $response['usage']['num_sources_used'] ?? null,
        ];
    }
}
