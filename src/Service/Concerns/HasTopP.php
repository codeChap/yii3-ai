<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service\Concerns;

use Codechap\Yii3Ai\Service\AbstractAiService;

/**
 * Nucleus sampling (top_p) option.
 *
 * @psalm-require-extends AbstractAiService
 */
trait HasTopP
{
    protected ?float $topP = null;

    public function withTopP(float $topP): static
    {
        return $this->cloneWith('topP', $topP);
    }
}
