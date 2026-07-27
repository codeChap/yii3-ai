<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service;

use Codechap\Yii3Ai\HttpTransportInterface;
use Codechap\Yii3Ai\JsonExtractor;
use Codechap\Yii3Ai\Prompt;
use Codechap\Yii3Ai\Service\Concerns\HasPenalties;
use Codechap\Yii3Ai\Service\Concerns\HasSeed;
use Codechap\Yii3Ai\Service\Concerns\HasStop;
use Codechap\Yii3Ai\Service\Concerns\HasTools;
use Codechap\Yii3Ai\Service\Concerns\HasTopP;
use Codechap\Yii3Ai\Service\Concerns\HasUser;
use Codechap\Yii3Ai\Service\Support\ChatCompletionResponse;
use Codechap\Yii3Ai\Service\Support\ModelCatalogue;
use Codechap\Yii3Ai\Service\Support\ToolCalls;

/**
 * OpenRouter chat completions service.
 *
 * OpenRouter exposes an OpenAI-compatible endpoint that routes to models from
 * many providers. Model identifiers are namespaced, e.g. "anthropic/claude-opus-5",
 * "openai/gpt-5.5" or "openrouter/auto" to let OpenRouter pick.
 *
 * @see https://openrouter.ai/docs
 */
final class OpenRouterService extends AbstractAiService
{
    use HasPenalties;
    use HasSeed;
    use HasStop;
    use HasTools;
    use HasTopP;
    use HasUser;

    private const SERVICE_TYPE = 'openrouter';

    /** @var array<mixed>|null */
    protected ?array $reasoning = null;
    protected mixed $toolChoice = null;
    /** @var array<mixed>|null */
    protected ?array $responseFormat = null;
    /** @var list<string>|null */
    protected ?array $models = null;
    /** @var array<mixed>|null */
    protected ?array $provider = null;
    /** @var list<string>|null */
    protected ?array $transforms = null;
    protected ?string $referer = null;
    protected ?string $title = null;

    public function __construct(
        string $apiKey,
        HttpTransportInterface $httpTransport,
        string $baseUrl = 'https://openrouter.ai/api/v1/',
    ) {
        parent::__construct($apiKey, $httpTransport, $baseUrl, 'anthropic/claude-opus-5');
    }

    /**
     * Set the reasoning effort for models that support reasoning tokens.
     */
    public function withReasoningEffort(string $effort): static
    {
        return $this->cloneWith('reasoning', ['effort' => $effort]);
    }

    /**
     * Set the full reasoning configuration, e.g. ['effort' => 'high', 'exclude' => true].
     *
     * @param array<mixed> $reasoning
     */
    public function withReasoning(array $reasoning): static
    {
        return $this->cloneWith('reasoning', $reasoning);
    }

    /**
     * @param array<mixed> $format
     */
    public function withResponseFormat(array $format): static
    {
        return $this->cloneWith('responseFormat', $format);
    }

    /**
     * Set fallback models, tried in order when the primary model is unavailable.
     *
     * @param list<string> $models
     */
    public function withModels(array $models): static
    {
        return $this->cloneWith('models', $models);
    }

    /**
     * Set provider routing preferences, e.g. ['order' => ['anthropic'], 'allow_fallbacks' => false].
     *
     * @param array<mixed> $provider
     */
    public function withProvider(array $provider): static
    {
        return $this->cloneWith('provider', $provider);
    }

    /**
     * Set prompt transforms, e.g. ['middle-out'].
     *
     * @param list<string> $transforms
     */
    public function withTransforms(array $transforms): static
    {
        return $this->cloneWith('transforms', $transforms);
    }

    /**
     * Set the site URL sent as the HTTP-Referer header, used for OpenRouter attribution.
     */
    public function withReferer(string $referer): static
    {
        return $this->cloneWith('referer', $referer);
    }

    /**
     * Set the site name sent as the X-Title header, used for OpenRouter attribution.
     */
    public function withTitle(string $title): static
    {
        return $this->cloneWith('title', $title);
    }

    public function query(string|array $prompts): string|array
    {
        Prompt::validate($prompts);

        $response = $this->executeQuery($prompts);
        $toolCalls = ChatCompletionResponse::firstToolCalls($response);

        if ($toolCalls !== null) {
            return ToolCalls::format($toolCalls)[0];
        }

        return ChatCompletionResponse::firstContentOrJson($response, $this->json, self::SERVICE_TYPE);
    }

    public function queryAll(string|array $prompts): array
    {
        Prompt::validate($prompts);

        $response = $this->executeQuery($prompts);
        $results = [];

        foreach ($response['choices'] ?? [] as $choice) {
            $message = $choice['message'] ?? [];

            if (isset($message['tool_calls'])) {
                $results[] = ToolCalls::format($message['tool_calls']);

                continue;
            }

            if (!isset($message['content'])) {
                continue;
            }

            $results[] = $this->json
                ? JsonExtractor::extractOrFail($message['content'], self::SERVICE_TYPE)
                : $message['content'];
        }

        return $results;
    }

    /**
     * Retrieve the available models from the OpenRouter catalogue.
     *
     * @param string|null $column Optional column to pluck from each entry, e.g. "id".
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
        return $this->postChatCompletions(
            [
                'messages' => Prompt::formatChatMessages($prompts, $this->systemPrompt),
                'model' => $this->model,
                'models' => $this->models,
                'provider' => $this->provider,
                'transforms' => $this->transforms,
                'frequency_penalty' => $this->frequencyPenalty,
                'max_tokens' => $this->maxTokens,
                'presence_penalty' => $this->presencePenalty,
                'reasoning' => $this->reasoning,
                'response_format' => ChatCompletionResponse::resolveResponseFormat($this->responseFormat, $this->json),
                'seed' => $this->seed,
                'stop' => $this->stop,
                'temperature' => $this->temperature,
                'tool_choice' => $this->toolChoice,
                'tools' => $this->tools,
                'top_p' => $this->topP,
                'user' => $this->user,
            ],
            $this->headers(),
        );
    }

    /**
     * @return array<string, string>
     */
    private function headers(): array
    {
        $headers = $this->bearerHeaders();

        if ($this->referer !== null) {
            $headers['HTTP-Referer'] = $this->referer;
        }

        if ($this->title !== null) {
            $headers['X-Title'] = $this->title;
        }

        return $headers;
    }
}
