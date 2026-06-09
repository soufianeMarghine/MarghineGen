<?php

namespace MarghineILabs\MarghineGen\Resolvers;

/**
 * Extracts and normalizes validation rules from field definitions.
 * Supports both explicit `validation` keys and auto-inferred rules.
 */
class ValidationRuleResolver
{
    /**
     * Build a validation rules array for all fields in a module.
     * Returns   ['field_name' => 'rule|rule|...', ...]
     */
    public function resolveRules(array $fields, bool $forUpdate = false): array
    {
        $rules = [];

        foreach ($fields as $field) {
            $fieldRules = $this->resolveFieldRules($field, $forUpdate);
            if (! empty($fieldRules)) {
                $rules[$field['name']] = $fieldRules;
            }
        }

        return $rules;
    }

    /**
     * Build the rule string for a single field.
     */
    public function resolveFieldRules(array $field, bool $forUpdate = false): string
    {
        // If explicit validation is defined in the YAML, use it
        if (! empty($field['validation'])) {
            if ($forUpdate) {
                return 'sometimes|'.$field['validation'];
            }

            return $field['validation'];
        }

        // Auto-infer rules
        $rules = [];

        if (! ($field['nullable'] ?? false) && ! $forUpdate) {
            $rules[] = 'required';
        } else {
            $rules[] = $forUpdate ? 'sometimes' : 'nullable';
            if ($field['nullable'] ?? false) {
                $rules[] = 'nullable';
            }
        }

        $rules = array_merge($rules, $this->inferTypeRules($field));

        return implode('|', array_filter($rules));
    }

    /**
     * Infer type-specific validation rules.
     */
    protected function inferTypeRules(array $field): array
    {
        $type = strtolower($field['type'] ?? 'string');
        $rules = [];

        switch ($type) {
            case 'string':
            case 'email':
            case 'url':
            case 'phone':
            case 'password':
            case 'file':
            case 'image':
                $rules[] = 'string';
                if ($length = $field['length'] ?? null) {
                    $rules[] = "max:{$length}";
                }
                if ($type === 'email') {
                    $rules[] = 'email';
                }
                if ($type === 'url') {
                    $rules[] = 'url';
                }
                if ($type === 'image') {
                    array_pop($rules);
                    $rules[] = 'image';
                }
                if ($type === 'file') {
                    array_pop($rules);
                    $rules[] = 'file';
                }
                break;

            case 'text':
            case 'longtext':
                $rules[] = 'string';
                break;

            case 'integer':
            case 'biginteger':
                $rules[] = 'integer';
                break;

            case 'float':
            case 'double':
            case 'decimal':
            case 'money':
                $rules[] = 'numeric';
                break;

            case 'boolean':
                $rules[] = 'boolean';
                break;

            case 'date':
                $rules[] = 'date';
                break;

            case 'datetime':
            case 'timestamp':
                $rules[] = 'date';
                break;

            case 'json':
                $rules[] = 'array';
                break;

            case 'uuid':
                $rules[] = 'uuid';
                break;

            case 'enum':
                $values = $field['values'] ?? [];
                $list = implode(',', $values);
                $rules[] = "in:{$list}";
                break;
        }

        if ($field['unique'] ?? false) {
            $table = $field['_table'] ?? '';
            $rules[] = $table ? "unique:{$table},{$field['name']}" : 'unique';
        }

        return $rules;
    }

    /**
     * Format rules array as PHP array string for injection into stubs.
     */
    public function toPhpArray(array $rules, int $indent = 12): string
    {
        $pad = str_repeat(' ', $indent);
        $lines = [];

        foreach ($rules as $field => $rule) {
            $lines[] = "{$pad}'{$field}' => '{$rule}',";
        }

        return implode("\n", $lines);
    }
}
