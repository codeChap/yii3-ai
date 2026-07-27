<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service\Support;

/**
 * Formats OpenAI-compatible tool_calls payloads into a consistent structure.
 *
 * @internal
 */
final class ToolCalls
{
    /**
     * @param array<int, array<string, mixed>> $toolCalls
     *
     * @return list<array{id: string, type: string, function: array{name: string, arguments: mixed}}>
     */
    public static function format(array $toolCalls): array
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
}
