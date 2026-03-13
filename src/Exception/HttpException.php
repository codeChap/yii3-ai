<?php

declare(strict_types=1);

namespace Codechap\Yii3Ai\Exception;

use RuntimeException;
use Throwable;
use Yiisoft\FriendlyException\FriendlyExceptionInterface;

/**
 * Exception for HTTP transport errors.
 */
final class HttpException extends RuntimeException implements FriendlyExceptionInterface
{
    public function __construct(
        private readonly int $statusCode,
        string $message = '',
        int $code = 0,
        Throwable|null $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    public function getName(): string
    {
        return sprintf('AI HTTP Error (status %d)', $this->statusCode);
    }

    public function getSolution(): ?string
    {
        return match (true) {
            $this->statusCode === 401 => 'Check that your API key is valid and has not expired.',
            $this->statusCode === 429 => 'You have exceeded the API rate limit. Wait and try again.',
            $this->statusCode >= 500 => 'The AI service is experiencing issues. Try again later.',
            $this->statusCode >= 400 => 'Check the request parameters and API documentation.',
            default => null,
        };
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}
