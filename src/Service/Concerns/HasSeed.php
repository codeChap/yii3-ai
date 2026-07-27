<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service\Concerns;

use Codechap\Yii3Ai\Service\AbstractAiService;

/**
 * Deterministic sampling seed option.
 *
 * @psalm-require-extends AbstractAiService
 */
trait HasSeed
{
    protected ?int $seed = null;

    public function withSeed(int $seed): static
    {
        return $this->cloneWith('seed', $seed);
    }
}
