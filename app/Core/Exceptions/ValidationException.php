<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

final class ValidationException extends HttpException
{
    public function __construct(private readonly array $errors)
    {
        parent::__construct(422, 'The given data was invalid.');
    }

    public static function withMessages(array $messages): self
    {
        $errors = [];

        foreach ($messages as $field => $message) {
            $errors[$field] = is_array($message) ? array_values($message) : [$message];
        }

        return new self($errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
