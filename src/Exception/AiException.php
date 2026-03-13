<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Exception;

use RuntimeException;
use Throwable;
use Yiisoft\FriendlyException\FriendlyExceptionInterface;

/**
 * Exception for AI service errors.
 */
final class AiException extends RuntimeException implements FriendlyExceptionInterface
{
    public function __construct(
        private readonly string $serviceType,
        string $message = '',
        int $code = 0,
        Throwable|null $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    public function getName(): string
    {
        return sprintf('AI Service Error (%s)', $this->serviceType);
    }

    public function getSolution(): string
    {
        return sprintf(
            'Check your "%s" service configuration in params under "codechap/yii3-ai > services > %s".',
            $this->serviceType,
            $this->serviceType,
        );
    }

    public function getServiceType(): string
    {
        return $this->serviceType;
    }
}
