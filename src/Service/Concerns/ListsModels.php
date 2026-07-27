<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service\Concerns;

use Codechap\Yii3Ai\Service\AbstractAiService;
use Codechap\Yii3Ai\Service\Support\ModelCatalogue;

/**
 * Model catalogue retrieval via the OpenAI-compatible /models endpoint.
 *
 * @psalm-require-extends AbstractAiService
 */
trait ListsModels
{
    /**
     * Retrieve the available models from the provider's catalogue.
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
}
