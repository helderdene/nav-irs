<?php

namespace App\Services;

class FieldSchemaValidator
{
    /**
     * Valid field types for the field_schema format.
     *
     * @var list<string>
     */
    private const VALID_TYPES = ['text', 'textarea', 'number', 'select', 'combobox', 'date', 'checkbox', 'photo'];

    /**
     * Validate a field_schema array structure.
     *
     * @param  array<int, mixed>  $schema
     * @return array<int, string> Validation errors (empty if valid)
     */
    public function validate(array $schema): array
    {
        $errors = [];
        $keys = [];

        foreach ($schema as $index => $field) {
            $prefix = "Field [{$index}]";

            if (! is_array($field)) {
                $errors[] = "{$prefix}: must be an array.";

                continue;
            }

            foreach (['key', 'type', 'label', 'required', 'sort_order'] as $requiredKey) {
                if (! array_key_exists($requiredKey, $field)) {
                    $errors[] = "{$prefix}: missing required key '{$requiredKey}'.";
                }
            }

            if (isset($field['type']) && ! in_array($field['type'], self::VALID_TYPES, true)) {
                $errors[] = "{$prefix}: invalid type '{$field['type']}'. Must be one of: ".implode(', ', self::VALID_TYPES).'.';
            }

            if (array_key_exists('required', $field) && ! is_bool($field['required'])) {
                $errors[] = "{$prefix}: 'required' must be a boolean.";
            }

            if (array_key_exists('sort_order', $field) && ! is_int($field['sort_order'])) {
                $errors[] = "{$prefix}: 'sort_order' must be an integer.";
            }

            if (isset($field['key'])) {
                if (! is_string($field['key']) || $field['key'] === '') {
                    $errors[] = "{$prefix}: 'key' must be a non-empty string.";
                } else {
                    if (in_array($field['key'], $keys, true)) {
                        $errors[] = "{$prefix}: duplicate key '{$field['key']}'.";
                    }
                    $keys[] = $field['key'];
                }
            }

            if (isset($field['type']) && in_array($field['type'], ['select', 'combobox'], true)) {
                if (! isset($field['options']) || ! is_array($field['options'])) {
                    $errors[] = "{$prefix}: type '{$field['type']}' requires an 'options' array.";
                }
            }

            if (isset($field['type']) && $field['type'] === 'combobox') {
                if (! array_key_exists('allow_custom', $field) || ! is_bool($field['allow_custom'])) {
                    $errors[] = "{$prefix}: type 'combobox' requires 'allow_custom' boolean.";
                }
            }
        }

        return $errors;
    }

    /**
     * Check if a schema is valid (convenience method).
     *
     * @param  array<int, mixed>  $schema
     */
    public function isValid(array $schema): bool
    {
        return count($this->validate($schema)) === 0;
    }
}
