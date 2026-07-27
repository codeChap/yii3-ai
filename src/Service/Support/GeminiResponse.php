<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service\Support;

use Codechap\Yii3Ai\Exception\AiException;
use Codechap\Yii3Ai\JsonExtractor;

/**
 * Extracts content from Google Generative AI (Gemini) responses.
 *
 * @internal
 */
final class GeminiResponse
{
    private const SERVICE_TYPE = 'google';

    /**
     * @param array<string, mixed> $response
     *
     * @return string|array<mixed>
     */
    public static function first(array $response, bool $json): string|array
    {
        self::assertNotBlocked($response);

        if (!isset($response['candidates'][0])) {
            self::assertNoApiError($response);

            throw new AiException(self::SERVICE_TYPE, 'Invalid response structure: No candidates found.');
        }

        return self::requireCandidatePart($response['candidates'][0], $json);
    }

    /**
     * @param array<string, mixed> $response
     *
     * @return array<mixed>
     */
    public static function all(array $response, bool $json): array
    {
        self::assertNotBlocked($response);

        if (!isset($response['candidates']) || !is_array($response['candidates'])) {
            self::assertNoApiError($response);

            return [];
        }

        $results = [];

        foreach ($response['candidates'] as $candidate) {
            $extracted = self::tryCandidatePart($candidate, $json);

            if ($extracted !== null) {
                $results[] = $extracted;
            }
        }

        return $results;
    }

    /**
     * @param array<string, mixed> $response
     */
    private static function assertNotBlocked(array $response): void
    {
        if (isset($response['promptFeedback']['blockReason'])) {
            throw new AiException(
                self::SERVICE_TYPE,
                'Prompt was blocked: ' . $response['promptFeedback']['blockReason'],
            );
        }
    }

    /**
     * @param array<string, mixed> $response
     */
    private static function assertNoApiError(array $response): void
    {
        if (isset($response['error']['message'])) {
            throw new AiException(self::SERVICE_TYPE, 'Google API Error: ' . $response['error']['message']);
        }
    }

    /**
     * @param array<string, mixed> $candidate
     *
     * @return string|array<mixed>
     */
    private static function requireCandidatePart(array $candidate, bool $json): string|array
    {
        $part = $candidate['content']['parts'][0] ?? null;

        if ($part === null) {
            if (($candidate['finishReason'] ?? null) === 'STOP') {
                return '';
            }

            throw new AiException(self::SERVICE_TYPE, 'Invalid response: No content parts found.');
        }

        return self::decodePart($part, $json) ?? '';
    }

    /**
     * @param array<string, mixed> $candidate
     *
     * @return string|array<mixed>|null
     */
    private static function tryCandidatePart(array $candidate, bool $json): string|array|null
    {
        $part = $candidate['content']['parts'][0] ?? null;

        if ($part === null) {
            if (($candidate['finishReason'] ?? null) === 'STOP') {
                return '';
            }

            return null;
        }

        return self::decodePart($part, $json);
    }

    /**
     * @param array<string, mixed> $part
     *
     * @return string|array<mixed>|null
     */
    private static function decodePart(array $part, bool $json): string|array|null
    {
        if (isset($part['functionCall'])) {
            return self::formatFunctionCall($part['functionCall']);
        }

        if (!isset($part['text'])) {
            return null;
        }

        if ($json) {
            return self::extractJsonWithFallback($part['text']);
        }

        return $part['text'];
    }

    /**
     * Extract JSON from text with a raw json_decode fallback.
     *
     * @return string|array<mixed>
     */
    private static function extractJsonWithFallback(string $text): string|array
    {
        $extracted = JsonExtractor::extract($text);

        if ($extracted !== null) {
            return json_encode($extracted, JSON_THROW_ON_ERROR);
        }

        try {
            return json_decode($text, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new AiException(self::SERVICE_TYPE, 'Response does not contain valid JSON.');
        }
    }

    /**
     * @param array{name: string, args: array<mixed>} $functionCall
     *
     * @return array{type: string, function: array{name: string, arguments: array<mixed>}}
     */
    private static function formatFunctionCall(array $functionCall): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => $functionCall['name'],
                'arguments' => $functionCall['args'],
            ],
        ];
    }
}
