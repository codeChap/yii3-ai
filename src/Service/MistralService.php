<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service;

use Codechap\Yii3Ai\HttpTransportInterface;
use Codechap\Yii3Ai\Prompt;
use Codechap\Yii3Ai\Service\Concerns\HasStop;
use Codechap\Yii3Ai\Service\Concerns\HasTools;
use Codechap\Yii3Ai\Service\Concerns\HasTopP;
use Codechap\Yii3Ai\Service\Support\ChatCompletionResponse;
use Codechap\Yii3Ai\Service\Support\ModelCatalogue;

/**
 * Mistral AI chat completions service.
 */
final class MistralService extends AbstractAiService
{
    use HasStop;
    use HasTools;
    use HasTopP;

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

    public function query(string|array $prompts): string|array
    {
        Prompt::validate($prompts);

        return ChatCompletionResponse::firstContentOrJson(
            $this->executeQuery($prompts),
            $this->json,
            self::SERVICE_TYPE,
        );
    }

    public function queryAll(string|array $prompts): array
    {
        Prompt::validate($prompts);

        return ChatCompletionResponse::allContentsOrJson(
            $this->executeQuery($prompts),
            $this->json,
            self::SERVICE_TYPE,
        );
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
            $this->bearerHeaders(),
        );

        return ModelCatalogue::fromDataResponse($response, $column);
    }

    /**
     * @param string|array<mixed> $prompts
     *
     * @return array<string, mixed>
     */
    private function executeQuery(string|array $prompts): array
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
