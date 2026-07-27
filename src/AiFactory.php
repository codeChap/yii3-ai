<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai;

use Codechap\Yii3Ai\Service\AnthropicService;
use Codechap\Yii3Ai\Service\GoogleService;
use Codechap\Yii3Ai\Service\MistralService;
use Codechap\Yii3Ai\Service\OpenAiService;
use Codechap\Yii3Ai\Service\OpenRouterService;
use Codechap\Yii3Ai\Service\XaiService;
use InvalidArgumentException;

/**
 * Creates pre-configured AI service instances from Yii3 params.
 */
final class AiFactory implements AiFactoryInterface
{
    /** @var array<string, class-string<AiServiceInterface>> */
    private const SERVICE_MAP = [
        'openai' => OpenAiService::class,
        'anthropic' => AnthropicService::class,
        'mistral' => MistralService::class,
        'xai' => XaiService::class,
        'google' => GoogleService::class,
        'openrouter' => OpenRouterService::class,
    ];

    private readonly string $defaultServiceType;

    /** @var array<string, array<string, mixed>> */
    private readonly array $services;

    /**
     * @param array{default?: string, services?: array<string, array<string, mixed>>} $config
     */
    public function __construct(
        array $config,
        private readonly HttpTransportInterface $httpTransport,
    ) {
        $this->defaultServiceType = $config['default'] ?? 'openai';
        $this->services = $config['services'] ?? [];
    }

    public function create(?string $serviceType = null): AiServiceInterface
    {
        $type = $serviceType ?? $this->defaultServiceType;
        $serviceConfig = $this->requireServiceConfig($type);

        $serviceClass = self::SERVICE_MAP[$type];
        $service = new $serviceClass($this->requireApiKey($type, $serviceConfig), $this->httpTransport);

        $service = $this->applyCommonOptions($service, $serviceConfig);

        if ($service instanceof OpenRouterService) {
            $service = $this->applyOpenRouterOptions($service, $serviceConfig);
        }

        return $service;
    }

    /**
     * @return list<string>
     */
    public function getAvailableServices(): array
    {
        $available = [];

        foreach ($this->services as $type => $config) {
            if (isset($config['apiKey']) && $config['apiKey'] !== '') {
                $available[] = $type;
            }
        }

        return $available;
    }

    /**
     * @return array<string, mixed>
     */
    private function requireServiceConfig(string $type): array
    {
        if (!isset(self::SERVICE_MAP[$type])) {
            throw new InvalidArgumentException(
                sprintf(
                    'Unknown AI service type "%s". Supported: %s.',
                    $type,
                    implode(', ', array_keys(self::SERVICE_MAP)),
                ),
            );
        }

        if (!isset($this->services[$type])) {
            throw new InvalidArgumentException(
                sprintf(
                    'AI service "%s" is not configured. Add it to params under codechap/yii3-ai > services > %s.',
                    $type,
                    $type,
                ),
            );
        }

        return $this->services[$type];
    }

    /**
     * @param array<string, mixed> $serviceConfig
     */
    private function requireApiKey(string $type, array $serviceConfig): string
    {
        $apiKey = (string) ($serviceConfig['apiKey'] ?? '');

        if ($apiKey === '') {
            throw new InvalidArgumentException(
                sprintf('API key for AI service "%s" is not configured.', $type),
            );
        }

        return $apiKey;
    }

    /**
     * @param array<string, mixed> $serviceConfig
     */
    private function applyCommonOptions(AiServiceInterface $service, array $serviceConfig): AiServiceInterface
    {
        if (isset($serviceConfig['model']) && $serviceConfig['model'] !== '') {
            $service = $service->withModel($serviceConfig['model']);
        }

        if (isset($serviceConfig['temperature'])) {
            $service = $service->withTemperature((float) $serviceConfig['temperature']);
        }

        if (isset($serviceConfig['maxTokens'])) {
            $service = $service->withMaxTokens((int) $serviceConfig['maxTokens']);
        }

        if (isset($serviceConfig['systemPrompt']) && $serviceConfig['systemPrompt'] !== '') {
            $service = $service->withSystemPrompt($serviceConfig['systemPrompt']);
        }

        return $service;
    }

    /**
     * @param array<string, mixed> $serviceConfig
     */
    private function applyOpenRouterOptions(OpenRouterService $service, array $serviceConfig): OpenRouterService
    {
        if (isset($serviceConfig['referer']) && $serviceConfig['referer'] !== '') {
            $service = $service->withReferer((string) $serviceConfig['referer']);
        }

        if (isset($serviceConfig['title']) && $serviceConfig['title'] !== '') {
            $service = $service->withTitle((string) $serviceConfig['title']);
        }

        return $service;
    }
}
