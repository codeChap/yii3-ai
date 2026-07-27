<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai;

/**
 * Factory for creating configured AI service instances.
 */
interface AiFactoryInterface
{
    /**
     * Create an AI service instance.
     *
     * @param string|null $serviceType The service type (openai, anthropic, mistral, xai, google, openrouter).
     *                                 If null, the configured default service is used.
     *
     * @throws \InvalidArgumentException If the service type is not configured or has no API key.
     */
    public function create(?string $serviceType = null): AiServiceInterface;

    /**
     * Get the service types that have a non-empty API key configured.
     *
     * @return list<string>
     */
    public function getAvailableServices(): array;
}
