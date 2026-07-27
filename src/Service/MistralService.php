<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service;

use Codechap\Yii3Ai\HttpTransportInterface;
use Codechap\Yii3Ai\Prompt;
use Codechap\Yii3Ai\Service\Concerns\HasStop;
use Codechap\Yii3Ai\Service\Concerns\HasTools;
use Codechap\Yii3Ai\Service\Concerns\HasTopP;
use Codechap\Yii3Ai\Service\Concerns\ListsModels;
use Codechap\Yii3Ai\Service\Support\ChatCompletionResponse;

/**
 * Mistral AI chat completions service.
 */
final class MistralService extends AbstractAiService
{
    use HasStop;
    use HasTools;
    use HasTopP;
    use ListsModels;

    private const SERVICE_TYPE = 'mistral';

    protected ?bool $safeMode = null;

    public function __construct(
        string $apiKey,
        HttpTransportInterface $httpTransport,
        string $baseUrl = 'https://api.mistral.ai/v1/',
    ) {
        parent::__construct($apiKey, $httpTransport, $baseUrl, 'mistral-large-latest');
    }

    public function withSafeMode(bool $safeMode): static
    {
        return $this->cloneWith('safeMode', $safeMode);
    }

    protected function extractFirst(array $response): string|array
    {
        return ChatCompletionResponse::firstContentOrJson($response, $this->json, self::SERVICE_TYPE);
    }

    protected function extractAll(array $response): array
    {
        return ChatCompletionResponse::allContentsOrJson($response, $this->json, self::SERVICE_TYPE);
    }

    protected function executeQuery(string|array $prompts): array
    {
        return $this->postChatCompletions([
            'messages' => Prompt::formatChatMessages($prompts, $this->systemPrompt),
            'model' => $this->model,
            'temperature' => $this->temperature,
            'top_p' => $this->topP,
            'max_tokens' => $this->maxTokens,
            'safe_mode' => $this->safeMode,
            'tools' => $this->tools,
            'stop' => $this->stop,
        ]);
    }
}
