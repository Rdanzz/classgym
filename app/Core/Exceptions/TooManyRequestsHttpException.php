<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

final class TooManyRequestsHttpException extends HttpException
{
    public function __construct(private readonly int $retryAfterSeconds, string $message = '')
    {
        parent::__construct(429, $message, ['Retry-After' => (string) max(1, $retryAfterSeconds)]);
    }

    public function retryAfterSeconds(): int
    {
        return max(1, $this->retryAfterSeconds);
    }
}
