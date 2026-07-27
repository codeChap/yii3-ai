<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Service\Concerns;

use Codechap\Yii3Ai\Service\AbstractAiService;

/**
 * End-user identifier option.
 *
 * @psalm-require-extends AbstractAiService
 */
trait HasUser
{
    protected ?string $user = null;

    public function withUser(string $user): static
    {
        return $this->cloneWith('user', $user);
    }
}
