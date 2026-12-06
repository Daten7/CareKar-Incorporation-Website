<?php

declare(strict_types=1);

namespace CareKar\Support;

use DateTimeImmutable;

/**
 * Small rule-based validator.
 * Rules: required, email, phone, min:n, max:n, int, between:a,b, date, in:a,b,c, same:field, plate
 */
final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    /**
     * @param array<string, string> $data
     * @param array<string, string> $rules  field => 'required|email|max:190'
     * @param array<string, string> $labels field => human label
     */
    public function __construct(private array $data, array $rules, private array $labels = [])
    {
        foreach ($rules as $field => $ruleString) {
            $this->check($field, explode('|', $ruleString));
        }
    }

    /**
     * @param array<string, string> $data
     * @param array<string, string> $rules
     * @param array<string, string> $labels
     */
    public static function make(array $data, array $rules, array $labels = []): self
    {
        return new self($data, $rules, $labels);
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<string, string> first error per field */
    public function errors(): array
    {
        return $this->errors;
    }

    public function addError(string $field, string $message): void
    {
        $this->errors[$field] ??= $message;
    }

    /** @param list<string> $rules */
    private function check(string $field, array $rules): void
    {
        $value = trim($this->data[$field] ?? '');
        $label = $this->labels[$field] ?? ucfirst(str_replace('_', ' ', $field));

        if ($value === '') {
            if (in_array('required', $rules, true)) {
                $this->addError($field, "{$label} is required.");
            }

            return; // optional and empty: skip other rules
        }

        foreach ($rules as $rule) {
            [$name, $arg] = array_pad(explode(':', $rule, 2), 2, '');
            $error = match ($name) {
                'email' => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : "Enter a valid email address.",
                'phone' => preg_match('/^\+?[0-9 ()\-]{7,20}$/', $value) ? null : "Enter a valid phone number.",
                'min' => mb_strlen($value) >= (int) $arg ? null : "{$label} must be at least {$arg} characters.",
                'max' => mb_strlen($value) <= (int) $arg ? null : "{$label} must be {$arg} characters or fewer.",
                'int' => preg_match('/^\d+$/', $value) ? null : "{$label} must be a whole number.",
                'between' => $this->between($value, $arg) ? null : "{$label} must be between " . str_replace(',', ' and ', $arg) . '.',
                'date' => self::isDate($value) ? null : "Enter a valid date.",
                'time' => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) ? null : "Choose a valid time.",
                'in' => in_array($value, explode(',', $arg), true) ? null : "Choose a valid {$label}.",
                'same' => $value === ($this->data[$arg] ?? null) ? null : "{$label} does not match.",
                'plate' => preg_match('/^[A-Za-z0-9 \-]{2,15}$/', $value) ? null : "Enter a valid number plate (letters, numbers, dashes).",
                default => null,
            };
            if ($error !== null) {
                $this->addError($field, $error);

                return;
            }
        }
    }

    private function between(string $value, string $arg): bool
    {
        [$min, $max] = array_map('intval', explode(',', $arg));

        return preg_match('/^\d+$/', $value) === 1 && (int) $value >= $min && (int) $value <= $max;
    }

    public static function isDate(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
