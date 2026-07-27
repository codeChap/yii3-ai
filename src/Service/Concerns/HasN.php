<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service\Concerns;

use Codechap\Yii3Ai\Service\AbstractAiService;

/**
 * Number of completions (n) option.
 *
 * @psalm-require-extends AbstractAiService
 */
trait HasN
{
    protected ?int $n = null;

    public function withN(int $n): static
    {
        return $this->cloneWith('n', $n);
    }
}
