<?php

declare(strict_types=1);

namespace App\Core\Validation;

use App\Core\Container;
use App\Core\Database\Connection;
use App\Core\Exceptions\ValidationException;
use App\Core\Http\UploadedFile;
use App\Core\Support\Clock;
use App\Core\Support\Translator;
use DateTimeImmutable;
use InvalidArgumentException;

final class Validator
{
    private const PRESENCE_RULES = ['required', 'nullable', 'password'];

    private const NUMERIC_RULES = ['integer', 'numeric'];

    private const MIME_TYPES_BY_EXTENSION = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
        'pdf' => ['application/pdf'],
    ];

    private const DATE_FORMAT = 'Y-m-d';

    public function __construct(
        private readonly Translator $translator,
        private readonly Clock $clock,
        private readonly Container $container,
    ) {
    }

    public function validate(array $data, array $rules, array $labels = [], array $messages = []): array
    {
        $errors = [];
        $validated = [];

        foreach ($rules as $field => $definition) {
            $ruleSet = $this->parseRules($definition);
            $ruleNames = array_column($ruleSet, 0);
            $value = $data[$field] ?? null;

            if (is_string($value) && !mb_check_encoding($value, 'UTF-8')) {
                $errors[$field][] = $this->message($field, 'encoding', [], $labels, $messages);
                continue;
            }

            $value = $this->normalize($value, in_array('password', $ruleNames, true));

            if ($this->isEmpty($value)) {
                if (in_array('required', $ruleNames, true)) {
                    $errors[$field][] = $this->message($field, 'required', [], $labels, $messages);
                    continue;
                }

                $validated[$field] = null;
                continue;
            }

            foreach ($ruleSet as [$rule, $parameters]) {
                if (in_array($rule, self::PRESENCE_RULES, true)) {
                    continue;
                }

                if (!$this->passes($rule, $field, $value, $parameters, $data, $ruleNames)) {
                    $errors[$field][] = $this->message($field, $rule, $this->messageParameters($rule, $parameters, $labels), $labels, $messages);
                    break;
                }
            }

            if (!isset($errors[$field])) {
                $validated[$field] = $value;
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return $validated;
    }

    private function parseRules(string|array $definition): array
    {
        $rules = is_string($definition) ? explode('|', $definition) : $definition;
        $parsed = [];

        foreach ($rules as $rule) {
            [$name, $parameterList] = array_pad(explode(':', $rule, 2), 2, null);
            $parsed[] = [$name, $parameterList === null ? [] : explode(',', $parameterList)];
        }

        return $parsed;
    }

    private function normalize(mixed $value, bool $preserveWhitespace): mixed
    {
        if (!is_string($value) || $preserveWhitespace) {
            return $value;
        }

        return trim(str_replace(["\r\n", "\r"], "\n", $value));
    }

    private function isEmpty(mixed $value): bool
    {
        return $value === null
            || $value === ''
            || $value === []
            || ($value instanceof UploadedFile && !$value->isPresent());
    }

    private function passes(string $rule, string $field, mixed &$value, array $parameters, array $data, array $ruleNames): bool
    {
        return match ($rule) {
            'string' => is_string($value),
            'integer' => $this->validateInteger($value),
            'numeric' => is_numeric($value),
            'boolean' => $this->validateBoolean($value),
            'min' => $this->size($value, $ruleNames) >= (float) $parameters[0],
            'max' => $this->size($value, $ruleNames) <= (float) $parameters[0],
            'between' => $this->size($value, $ruleNames) >= (float) $parameters[0] && $this->size($value, $ruleNames) <= (float) $parameters[1],
            'max_bytes' => is_string($value) && strlen($value) <= (int) $parameters[0],
            'in' => is_scalar($value) && in_array((string) $value, $parameters, true),
            'email' => $this->validateEmail($value),
            'phone_id' => $this->validatePhone($value),
            'date', 'date_format' => $this->parseDate($value, $parameters[0] ?? self::DATE_FORMAT) !== null,
            'time' => $this->parseDate($value, 'H:i') !== null,
            'before_or_equal' => $this->compareDate($value, $parameters[0], $data, static fn (int $result): bool => $result <= 0),
            'after_or_equal' => $this->compareDate($value, $parameters[0], $data, static fn (int $result): bool => $result >= 0),
            'min_age' => $this->validateMinimumAge($value, (int) $parameters[0]),
            'https_url' => is_string($value) && mb_strlen($value) <= 500 && filter_var($value, FILTER_VALIDATE_URL) !== false && str_starts_with(strtolower($value), 'https://') && preg_match('/[\s<>"\']/', $value) !== 1,
            'confirmed' => is_string($value) && ($data[$field . '_confirmation'] ?? null) === $value,
            'person_name' => is_string($value) && preg_match("/^\p{L}[\p{L}\p{M} .'\-]*$/u", $value) === 1,
            'plain_text' => is_string($value) && $this->isPlainText($value),
            'slug' => is_string($value) && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value) === 1,
            'digits' => is_string($value) && ctype_digit($value),
            'unique' => $this->validateUnique($value, $parameters),
            'exists' => $this->validateExists($value, $parameters),
            'file' => $value instanceof UploadedFile && $value->isValid(),
            'mimes' => $this->validateMimes($value, $parameters),
            'max_kb' => $value instanceof UploadedFile && $value->size <= (int) $parameters[0] * 1024,
            default => throw new InvalidArgumentException("Validation rule [{$rule}] is not supported."),
        };
    }

    private function validateInteger(mixed &$value): bool
    {
        $integer = filter_var($value, FILTER_VALIDATE_INT);

        if ($integer === false || is_bool($value)) {
            return false;
        }

        $value = $integer;

        return true;
    }

    private function validateBoolean(mixed &$value): bool
    {
        $accepted = [true, 1, '1', 'on', 'true', 'yes'];
        $rejected = [false, 0, '0', 'off', 'false', 'no'];

        if (in_array($value, $accepted, true)) {
            $value = true;

            return true;
        }

        if (in_array($value, $rejected, true)) {
            $value = false;

            return true;
        }

        return false;
    }

    private function validateEmail(mixed &$value): bool
    {
        if (!is_string($value) || mb_strlen($value) > 150 || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        $value = mb_strtolower($value);

        return true;
    }

    private function validatePhone(mixed &$value): bool
    {
        if (!is_string($value)) {
            return false;
        }

        $digits = preg_replace('/[\s\-().]/', '', $value) ?? '';

        if (preg_match('/^(?:\+62|62|0)(8\d{7,12})$/', $digits, $matches) !== 1) {
            return false;
        }

        $value = '+62' . $matches[1];

        return true;
    }

    private function size(mixed $value, array $ruleNames): float
    {
        return match (true) {
            $value instanceof UploadedFile => $value->size / 1024,
            is_array($value) => count($value),
            array_intersect($ruleNames, self::NUMERIC_RULES) !== [] && is_numeric($value) => (float) $value,
            default => mb_strlen((string) $value),
        };
    }

    private function parseDate(mixed $value, string $format): ?DateTimeImmutable
    {
        if (!is_string($value)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!' . $format, $value, $this->clock->now()->getTimezone());

        if ($date === false || $date->format($format) !== $value) {
            return null;
        }

        return $date;
    }

    private function compareDate(mixed $value, string $reference, array $data, callable $accept): bool
    {
        $date = $this->parseDate($value, self::DATE_FORMAT);
        $referenceDate = $this->resolveReferenceDate($reference, $data);

        if ($date === null || $referenceDate === null) {
            return false;
        }

        return $accept($date <=> $referenceDate);
    }

    private function resolveReferenceDate(string $reference, array $data): ?DateTimeImmutable
    {
        if ($reference === 'today') {
            return $this->clock->today();
        }

        if (array_key_exists($reference, $data)) {
            return $this->parseDate(is_string($data[$reference]) ? trim($data[$reference]) : null, self::DATE_FORMAT);
        }

        return $this->parseDate($reference, self::DATE_FORMAT);
    }

    private function validateMinimumAge(mixed $value, int $years): bool
    {
        $birthDate = $this->parseDate($value, self::DATE_FORMAT);

        return $birthDate !== null && $birthDate <= $this->clock->today()->modify('-' . $years . ' years');
    }

    private function isPlainText(string $value): bool
    {
        if (preg_match('/[<>]/', $value) === 1) {
            return false;
        }

        if (preg_match('/&(?:#[0-9]+|#x[0-9a-f]+|[a-z][a-z0-9]{1,31});/i', $value) === 1) {
            return false;
        }

        return preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value) !== 1;
    }

    private function validateUnique(mixed $value, array $parameters): bool
    {
        [$table, $column, $ignoreId, $idColumn] = array_pad($parameters, 4, null);
        $query = $this->connection()->table((string) $table)->where((string) $column, '=', $value);

        if ($ignoreId !== null && $ignoreId !== '') {
            $query->where($idColumn ?? 'id', '<>', $ignoreId);
        }

        return !$query->exists();
    }

    private function validateExists(mixed $value, array $parameters): bool
    {
        [$table, $column] = array_pad($parameters, 2, null);

        return $this->connection()->table((string) $table)->where($column ?? 'id', '=', $value)->exists();
    }

    private function validateMimes(mixed $value, array $parameters): bool
    {
        if (!$value instanceof UploadedFile) {
            return false;
        }

        $extension = $value->clientExtension();

        if (!in_array($extension, $parameters, true) || !isset(self::MIME_TYPES_BY_EXTENSION[$extension])) {
            return false;
        }

        return in_array($value->detectedMimeType(), self::MIME_TYPES_BY_EXTENSION[$extension], true);
    }

    private function connection(): Connection
    {
        return $this->container->make(Connection::class);
    }

    private function messageParameters(string $rule, array $parameters, array $labels): array
    {
        return match ($rule) {
            'min', 'max', 'max_kb', 'max_bytes', 'min_age' => ['limit' => $parameters[0] ?? ''],
            'between' => ['min' => $parameters[0] ?? '', 'max' => $parameters[1] ?? ''],
            'mimes' => ['values' => implode(', ', $parameters)],
            'before_or_equal', 'after_or_equal' => ['date' => $this->referenceLabel($parameters[0] ?? '', $labels)],
            default => [],
        };
    }

    private function referenceLabel(string $reference, array $labels): string
    {
        if ($reference === 'today') {
            return $this->translator->get('validation.today');
        }

        return $labels[$reference] ?? $this->attributeLabel($reference, $labels);
    }

    private function message(string $field, string $rule, array $parameters, array $labels, array $messages): string
    {
        $key = $messages[$field . '.' . $rule] ?? 'validation.' . $rule;

        return $this->translator->get($key, array_merge(['attribute' => $this->attributeLabel($field, $labels)], $parameters));
    }

    private function attributeLabel(string $field, array $labels): string
    {
        if (isset($labels[$field])) {
            return $labels[$field];
        }

        $key = 'validation.attributes.' . $field;

        return $this->translator->has($key) ? $this->translator->get($key) : str_replace('_', ' ', $field);
    }
}
