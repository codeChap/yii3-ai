<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service;

use Codechap\Yii3Ai\HttpTransportInterface;
use Codechap\Yii3Ai\Prompt;
use Codechap\Yii3Ai\Service\Concerns\HasN;
use Codechap\Yii3Ai\Service\Concerns\HasPenalties;
use Codechap\Yii3Ai\Service\Concerns\HasSeed;
use Codechap\Yii3Ai\Service\Concerns\HasStop;
use Codechap\Yii3Ai\Service\Concerns\HasTools;
use Codechap\Yii3Ai\Service\Concerns\HasTopP;
use Codechap\Yii3Ai\Service\Concerns\HasUser;
use Codechap\Yii3Ai\Service\Support\ChatCompletionResponse;

/**
 * OpenAI chat completions service.
 */
final class OpenAiService extends AbstractAiService
{
    use HasN;
    use HasPenalties;
    use HasSeed;
    use HasStop;
    use HasTools;
    use HasTopP;
    use HasUser;

    protected ?string $reasoningEffort = null;
    protected mixed $toolChoice = null;
    /** @var array<mixed>|null */
    protected ?array $responseFormat = null;

    public function __construct(
        string $apiKey,
        HttpTransportInterface $httpTransport,
        string $baseUrl = 'https://api.openai.com/v1/',
    ) {
        parent::__construct($apiKey, $httpTransport, $baseUrl, 'gpt-5.5');
    }

    public function withReasoningEffort(string $effort): static
    {
        return $this->cloneWith('reasoningEffort', $effort);
    }

    /**
     * @param array<mixed> $format
     */
    public function withResponseFormat(array $format): static
    {
        return $this->cloneWith('responseFormat', $format);
    }

    public function query(string|array $prompts): string|array
    {
        Prompt::validate($prompts);

        return ChatCompletionResponse::firstContent($this->executeQuery($prompts));
    }

    public function queryAll(string|array $prompts): array
    {
        Prompt::validate($prompts);

        return ChatCompletionResponse::allContents($this->executeQuery($prompts));
    }

    /**
     * @param string|array<mixed> $prompts
     *
     * @return array<string, mixed>
     */
    private function executeQuery(string|array $prompts): array
    {
        $usesCompletionTokens = self::usesMaxCompletionTokens($this->model);

        return $this->postChatCompletions([
            'messages' => Prompt::formatChatMessages($prompts, $this->systemPrompt),
            'model' => $this->model,
            'frequency_penalty' => $this->frequencyPenalty,
            'max_tokens' => $usesCompletionTokens ? null : $this->maxTokens,
            'max_completion_tokens' => $usesCompletionTokens ? $this->maxTokens : null,
            'n' => $this->n,
            'presence_penalty' => $this->presencePenalty,
            'response_format' => ChatCompletionResponse::resolveResponseFormat($this->responseFormat, $this->json),
            'seed' => $this->seed,
            'stop' => $this->stop,
            'temperature' => $this->temperature,
            'tool_choice' => $this->toolChoice,
            'tools' => $this->tools,
            'top_p' => $this->topP,
            'user' => $this->user,
            'reasoning_effort' => $this->reasoningEffort,
        ]);
    }

    /**
     * The GPT-5 and o-series models reject "max_tokens" and expect "max_completion_tokens".
     */
    private static function usesMaxCompletionTokens(string $model): bool
    {
        return preg_match('/^(gpt-[5-9]|o[1-9])/', $model) === 1;
    }
}
