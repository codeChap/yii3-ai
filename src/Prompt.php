<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai;

use InvalidArgumentException;

/**
 * Shared prompt validation and formatting utilities.
 *
 * @internal
 */
final class Prompt
{
    /**
     * Validate that prompts are not empty.
     *
     * @param string|array<mixed> $prompts
     */
    public static function validate(string|array $prompts): void
    {
        if (is_string($prompts) && trim($prompts) === '') {
            throw new InvalidArgumentException('Prompt cannot be empty.');
        }

        if (is_array($prompts) && $prompts === []) {
            throw new InvalidArgumentException('Prompts array cannot be empty.');
        }
    }

    /**
     * Format prompts into the OpenAI-compatible chat messages array.
     *
     * @param string|array<mixed> $prompts
     *
     * @return list<array{role: string, content: mixed}>
     */
    public static function formatChatMessages(string|array $prompts, string $systemPrompt = ''): array
    {
        $messages = [];

        if ($systemPrompt !== '') {
            $messages[] = ['role' => 'system', 'content' => $systemPrompt];
        }

        if (is_string($prompts)) {
            $messages[] = ['role' => 'user', 'content' => $prompts];

            return $messages;
        }

        foreach ($prompts as $message) {
            if (!isset($message['role'], $message['content'])) {
                throw new InvalidArgumentException("Each message must have 'role' and 'content' keys.");
            }

            $messages[] = $message;
        }

        return $messages;
    }
}
