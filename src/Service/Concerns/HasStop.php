<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service\Concerns;

use Codechap\Yii3Ai\Service\AbstractAiService;

/**
 * Stop sequences option.
 *
 * @psalm-require-extends AbstractAiService
 */
trait HasStop
{
    /** @var list<string>|null */
    protected ?array $stop = null;

    /**
     * @param list<string> $stop
     */
    public function withStop(array $stop): static
    {
        return $this->cloneWith('stop', $stop);
    }
}
