<?php

declare(strict_types=1);

namespace App\Validators;

use App\Exceptions\ValidationException;

/**
 * Reusable zero-dependency input validator supporting common SaaS rules.
 */
final class Validator
{
    /** @var array<string, mixed> */
    private array $data;

    /** @var array<string, array<int, string>> */
    private array $rules;

    /** @var array<string, array<int, string>> */
    private array $errors = [];

    /**
     * @param array<string, mixed> $data
     * @param array<string, string|array<int, string>> $rules
     */
    public function __construct(array $data, array $rules)
    {
        $this->data = $data;
        $this->rules = [];

        foreach ($rules as $field => $fieldRules) {
            if (is_string($fieldRules)) {
                $this->rules[$field] = array_filter(array_map('trim', explode('|', $fieldRules)));
            } else {
                $this->rules[$field] = $fieldRules;
            }
        }
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, string|array<int, string>> $rules
     */
    public static function make(array $data, array $rules): self
    {
        $validator = new self($data, $rules);
        $validator->validate();
        return $validator;
    }

    public function validate(): bool
    {
        $this->errors = [];

        foreach ($this->rules as $field => $fieldRules) {
            $value = $this->data[$field] ?? null;
            $isNullable = in_array('nullable', $fieldRules, true);
            $isEmpty = ($value === null || $value === '' || (is_array($value) && count($value) === 0));

            if ($isNullable && $isEmpty) {
                continue;
            }

            foreach ($fieldRules as $rule) {
                if ($rule === 'nullable') {
                    continue;
                }
                $this->applyRule($field, $value, $rule);
            }
        }

        return empty($this->errors);
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * @return array<string, mixed>
     */
    public function validated(): array
    {
        if ($this->fails()) {
            throw new ValidationException($this->errors);
        }

        $out = [];
        foreach (array_keys($this->rules) as $field) {
            if (array_key_exists($field, $this->data)) {
                $out[$field] = is_string($this->data[$field]) ? trim($this->data[$field]) : $this->data[$field];
            }
        }
        return $out;
    }

    /**
     * @param mixed $value
     */
    private function applyRule(string $field, $value, string $rule): void
    {
        [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);

        switch ($name) {
            case 'required':
                if ($value === null || (is_string($value) && trim($value) === '') || (is_array($value) && empty($value))) {
                    $this->addError($field, "The {$field} field is required.");
                }
                break;

            case 'email':
                if (!is_string($value) || filter_var(trim($value), FILTER_VALIDATE_EMAIL) === false) {
                    $this->addError($field, "The {$field} field must be a valid email address.");
                }
                break;

            case 'min':
                $min = (int) $param;
                $length = is_string($value) ? mb_strlen(trim($value), 'UTF-8') : (is_numeric($value) ? (float) $value : 0);
                if ($length < $min) {
                    $this->addError($field, "The {$field} field must be at least {$min}.");
                }
                break;

            case 'max':
                $max = (int) $param;
                $length = is_string($value) ? mb_strlen(trim($value), 'UTF-8') : (is_numeric($value) ? (float) $value : 0);
                if ($length > $max) {
                    $this->addError($field, "The {$field} field must not exceed {$max}.");
                }
                break;

            case 'in':
                $allowed = $param !== null ? explode(',', $param) : [];
                if (!in_array((string) $value, $allowed, true)) {
                    $this->addError($field, "The selected {$field} is invalid.");
                }
                break;

            case 'url':
                if (!is_string($value) || filter_var($value, FILTER_VALIDATE_URL) === false) {
                    $this->addError($field, "The {$field} field must be a valid URL.");
                } else {
                    $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
                    if (!in_array($scheme, ['http', 'https'], true)) {
                        $this->addError($field, "The {$field} field must use http or https.");
                    }
                }
                break;

            case 'numeric':
                if (!is_numeric($value)) {
                    $this->addError($field, "The {$field} field must be numeric.");
                }
                break;

            case 'alpha_dash':
                if (!is_string($value) || preg_match('/^[a-zA-Z0-9_-]+$/', $value) !== 1) {
                    $this->addError($field, "The {$field} field may only contain letters, numbers, dashes, and underscores.");
                }
                break;

            case 'uuid':
                if (!is_string($value) || preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $value) !== 1) {
                    $this->addError($field, "The {$field} field must be a valid UUID.");
                }
                break;

            case 'confirmed':
                $confirmation = $this->data[$field . '_confirmation'] ?? null;
                if ($value !== $confirmation) {
                    $this->addError($field, "The {$field} confirmation does not match.");
                }
                break;

            case 'regex':
                if (!is_string($value) || $param === null || @preg_match($param, $value) !== 1) {
                    $this->addError($field, "The {$field} format is invalid.");
                }
                break;
        }
    }

    private function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }
}
