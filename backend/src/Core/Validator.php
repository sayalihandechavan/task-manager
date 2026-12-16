<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\ValidationException;
use DateTimeImmutable;

final class Validator
{
    private array $errors = [];
    private array $validated = [];

    private function __construct(private readonly array $data, private readonly array $rules)
    {
    }

    /**
     * Rules use the format "required|string|max:150|in:a,b".
     * Throws ValidationException (422) and returns only the validated keys.
     */
    public static function validate(array $data, array $rules): array
    {
        $validator = new self($data, $rules);
        $validator->run();

        if ($validator->errors !== []) {
            throw new ValidationException($validator->errors);
        }

        return $validator->validated;
    }

    private function run(): void
    {
        foreach ($this->rules as $field => $ruleString) {
            $rules = explode('|', $ruleString);
            $value = $this->data[$field] ?? null;

            if (is_string($value)) {
                $value = trim($value);
            }

            $isEmpty = $value === null || $value === '';

            if ($isEmpty) {
                if (in_array('required', $rules, true)) {
                    $this->errors[$field][] = "The $field field is required.";
                } elseif (array_key_exists($field, $this->data)) {
                    $this->validated[$field] = null;
                }
                continue;
            }

            foreach ($rules as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $error = $this->check($field, $name, $arg, $value);
                if ($error !== null) {
                    $this->errors[$field][] = $error;
                    break;
                }
            }

            if (!isset($this->errors[$field])) {
                $this->validated[$field] = $value;
            }
        }
    }

    private function check(string $field, string $rule, ?string $arg, mixed $value): ?string
    {
        return match ($rule) {
            'required', 'nullable' => null,
            'string'  => is_string($value) ? null : "The $field must be a string.",
            'integer' => filter_var($value, FILTER_VALIDATE_INT) !== false ? null : "The $field must be an integer.",
            'email'   => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : "The $field must be a valid email address.",
            'min'     => mb_strlen((string) $value) >= (int) $arg ? null : "The $field must be at least $arg characters.",
            'max'     => mb_strlen((string) $value) <= (int) $arg ? null : "The $field may not be greater than $arg characters.",
            'in'      => in_array($value, explode(',', (string) $arg), true) ? null : "The selected $field is invalid.",
            'date'    => $this->isDate((string) $value) ? null : "The $field must be a date in YYYY-MM-DD format.",
            'password' => preg_match('/^(?=.*[A-Za-z])(?=.*\d).+$/', (string) $value)
                ? null : "The $field must contain at least one letter and one number.",
            default   => null,
        };
    }

    private function isDate(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
