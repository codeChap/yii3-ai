<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service\Support;

use Codechap\Yii3Ai\JsonExtractor;

/**
 * Extracts content from OpenAI-compatible chat completion responses.
 *
 * @internal
 */
final class ChatCompletionResponse
{
    /**
     * @param array<string, mixed> $response
     */
    public static function firstContent(array $response): string
    {
        return $response['choices'][0]['message']['content'] ?? '';
    }

    /**
     * @param array<string, mixed> $response
     *
     * @return list<string>
     */
    public static function allContents(array $response): array
    {
        $content = [];

        foreach ($response['choices'] ?? [] as $choice) {
            if (isset($choice['message']['content'])) {
                $content[] = $choice['message']['content'];
            }
        }

        return $content;
    }

    /**
     * @param array<string, mixed> $response
     *
     * @return string|array<mixed>
     */
    public static function firstContentOrJson(array $response, bool $json, string $serviceType): string|array
    {
        $text = self::firstContent($response);

        if ($json) {
            return JsonExtractor::extractOrFail($text, $serviceType);
        }

        return $text;
    }

    /**
     * @param array<string, mixed> $response
     *
     * @return array<mixed>
     */
    public static function allContentsOrJson(array $response, bool $json, string $serviceType): array
    {
        if (!$json) {
            return self::allContents($response);
        }

        $results = [];

        foreach ($response['choices'] ?? [] as $choice) {
            $results[] = JsonExtractor::extractOrFail($choice['message']['content'] ?? '', $serviceType);
        }

        return $results;
    }

    /**
     * @param array<string, mixed> $response
     *
     * @return array<int, array<string, mixed>>|null
     */
    private static function firstToolCalls(array $response): ?array
    {
        $toolCalls = $response['choices'][0]['message']['tool_calls'] ?? null;

        return is_array($toolCalls) ? $toolCalls : null;
    }

    /**
     * @param array<string, mixed> $response
     *
     * @return list<array{id: string, type: string, function: array{name: string, arguments: mixed}}>|null
     */
    public static function firstFormattedToolCalls(array $response): ?array
    {
        $toolCalls = self::firstToolCalls($response);

        return $toolCalls !== null ? self::formatToolCalls($toolCalls) : null;
    }

    /**
     * @param array<int, array<string, mixed>> $toolCalls
     *
     * @return list<array{id: string, type: string, function: array{name: string, arguments: mixed}}>
     */
    public static function formatToolCalls(array $toolCalls): array
    {
        $results = [];

        foreach ($toolCalls as $call) {
            $results[] = [
                'id' => $call['id'],
                'type' => $call['type'] ?? 'function',
                'function' => [
                    'name' => $call['function']['name'],
                    'arguments' => json_decode((string) $call['function']['arguments'], true),
                ],
            ];
        }

        return $results;
    }

    /**
     * Resolve response_format, defaulting to json_object when JSON mode is on.
     *
     * @param array<mixed>|null $responseFormat
     *
     * @return array<mixed>|null
     */
    public static function resolveResponseFormat(?array $responseFormat, bool $json): ?array
    {
        if ($responseFormat !== null) {
            return $responseFormat;
        }

        return $json ? ['type' => 'json_object'] : null;
    }
}
