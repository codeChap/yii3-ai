<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service\Support;

/**
 * Extracts model lists from OpenAI-compatible /models responses.
 *
 * @internal
 */
final class ModelCatalogue
{
    /**
     * @param array<string, mixed> $response
     *
     * @return array<mixed>
     */
    public static function fromDataResponse(array $response, ?string $column = null): array
    {
        if (empty($response['data'])) {
            return [];
        }

        if ($column !== null) {
            return array_column($response['data'], $column);
        }

        return $response['data'];
    }
}
