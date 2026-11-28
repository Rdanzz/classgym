<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class BusinessRuleException extends RuntimeException
{
    public function __construct(
        private readonly string $ruleCode,
        private readonly string $messageKey,
        private readonly array $messageParameters = [],
    ) {
        parent::__construct($ruleCode . ': ' . $messageKey);
    }

    public function ruleCode(): string
    {
        return $this->ruleCode;
    }

    public function messageKey(): string
    {
        return $this->messageKey;
    }

    public function messageParameters(): array
    {
        return $this->messageParameters;
    }
}
