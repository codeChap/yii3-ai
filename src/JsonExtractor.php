<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai;

/**
 * Extracts and decodes JSON from text that may contain markdown or other content.
 *
 * @internal
 */
final class JsonExtractor
{
    /**
     * Extract JSON from text and return encoded string, or throw on failure.
     *
     * @throws Exception\AiException If the text does not contain valid JSON.
     */
    public static function extractOrFail(string $text, string $serviceType): string
    {
        $extracted = self::extract($text);

        if ($extracted === null) {
            throw new Exception\AiException($serviceType, 'Response does not contain valid JSON.');
        }

        return json_encode($extracted, JSON_THROW_ON_ERROR);
    }

    /**
     * Extract the outermost JSON structure from a string.
     *
     * @return array<mixed>|null The decoded JSON, or null if extraction fails.
     */
    public static function extract(string $string): ?array
    {
        $string = trim($string);
        $result = self::findOutermostJson($string);

        if ($result !== null) {
            try {
                return json_decode($result, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                return null;
            }
        }

        return null;
    }

    private static function findOutermostJson(string $str): ?string
    {
        $stack = [];
        $start = -1;
        $end = -1;
        $inString = false;
        $escapeNext = false;
        $length = strlen($str);

        for ($i = 0; $i < $length; $i++) {
            $char = $str[$i];

            if ($inString) {
                if ($escapeNext) {
                    $escapeNext = false;
                } elseif ($char === '\\') {
                    $escapeNext = true;
                } elseif ($char === '"') {
                    $inString = false;
                }

                continue;
            }

            if ($char === '"') {
                $inString = true;

                continue;
            }

            if ($char === '{' || $char === '[') {
                if ($stack === []) {
                    $start = $i;
                }

                $stack[] = $char;
            } elseif ($char === '}' || $char === ']') {
                if ($stack === []) {
                    continue;
                }

                $last = array_pop($stack);

                if (($char === '}' && $last !== '{') || ($char === ']' && $last !== '[')) {
                    return null;
                }

                if ($stack === []) {
                    $end = $i;

                    break;
                }
            }
        }

        return ($start !== -1 && $end !== -1 && $stack === [])
            ? substr($str, $start, $end - $start + 1)
            : null;
    }
}
