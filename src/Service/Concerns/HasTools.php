<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service\Concerns;

use Codechap\Yii3Ai\Service\AbstractAiService;

/**
 * Tool (function calling) definitions option.
 *
 * @psalm-require-extends AbstractAiService
 */
trait HasTools
{
    /** @var array<mixed>|null */
    protected ?array $tools = null;

    /**
     * @param array<mixed> $tools
     */
    public function withTools(array $tools): static
    {
        return $this->cloneWith('tools', $tools);
    }
}
