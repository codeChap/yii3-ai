<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service\Concerns;

use Codechap\Yii3Ai\Service\AbstractAiService;

/**
 * Frequency and presence penalty options.
 *
 * @psalm-require-extends AbstractAiService
 */
trait HasPenalties
{
    protected ?float $frequencyPenalty = null;
    protected ?float $presencePenalty = null;

    public function withFrequencyPenalty(float $penalty): static
    {
        return $this->cloneWith('frequencyPenalty', $penalty);
    }

    public function withPresencePenalty(float $penalty): static
    {
        return $this->cloneWith('presencePenalty', $penalty);
    }
}
