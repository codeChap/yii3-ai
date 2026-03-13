<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai;

/**
 * Contract for AI service implementations.
 *
 * All configuration methods are immutable — they return a new instance
 * with the specified setting applied.
 */
interface AiServiceInterface
{
    /**
     * Return a new instance with the given model.
     */
    public function withModel(string $model): static;

    /**
     * Return a new instance with the given temperature.
     */
    public function withTemperature(float $temperature): static;

    /**
     * Return a new instance with the given max token limit.
     */
    public function withMaxTokens(int $maxTokens): static;

    /**
     * Return a new instance with the given system prompt.
     */
    public function withSystemPrompt(string $systemPrompt): static;

    /**
     * Return a new instance with JSON mode enabled or disabled.
     */
    public function withJson(bool $json = true): static;

    /**
     * Send a query and return the first response.
     *
     * @param string|array<int, array{role: string, content: string|array<mixed>}> $prompts
     *
     * @throws Exception\AiException If the query fails.
     *
     * @return string|array<mixed> The response content. Returns a string for text,
     *                             or an array for tool calls / structured responses.
     */
    public function query(string|array $prompts): string|array;

    /**
     * Send a query and return all responses.
     *
     * @param string|array<int, array{role: string, content: string|array<mixed>}> $prompts
     *
     * @throws Exception\AiException If the query fails.
     *
     * @return array<mixed> All response contents.
     */
    public function queryAll(string|array $prompts): array;
}
