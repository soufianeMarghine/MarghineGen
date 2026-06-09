<?php

namespace MarghineILabs\MarghineGen\Parsers;

/**
 * Validates a normalized schema array and returns a list of human-readable errors.
 * Designed to give the developer clear, actionable feedback.
 */
class SchemaValidator
{
    protected array $errors = [];

    protected array $allowedRelationshipTypes = [
        'hasOne', 'hasMany', 'belongsTo', 'belongsToMany',
        'hasManyThrough', 'hasOneThrough',
        'morphOne', 'morphMany', 'morphTo', 'morphToMany',
    ];

    protected array $allowedFieldTypes = [
        'string', 'text', 'longtext', 'integer', 'biginteger',
        'float', 'double', 'decimal', 'boolean',
        'date', 'datetime', 'timestamp', 'time', 'year',
        'json', 'uuid', 'ulid', 'enum',
        'file', 'image', 'email', 'url', 'phone', 'password', 'money',
    ];

    protected array $allowedPolicyActions = [
        'viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete',
    ];

    protected array $allowedPolicyChecks = [
        'authenticated', 'owner', 'member_or_owner', 'tenant', 'owner_or_tenant',
    ];

    /**
     * Validate a normalized schema array. Returns array of error strings.
     */
    public function validate(array $schema): array
    {
        $this->errors = [];

        $this->validateProject($schema['project'] ?? []);
        $this->validateModules($schema['modules'] ?? []);

        return $this->errors;
    }

    // ── Section validators ────────────────────────────────────────────────────

    protected function validateProject(array $project): void
    {
        if (empty($project['name'])) {
            $this->error('project.name is required.');
        }
    }

    protected function validateModules(array $modules): void
    {
        if (empty($modules)) {
            $this->error("At least one module must be defined under 'modules:'.");

            return;
        }

        $moduleNames = [];
        foreach ($modules as $i => $module) {
            $ctx = "modules[{$i}]";
            $this->validateModule($module, $ctx, $moduleNames);
            if (! empty($module['name'])) {
                $moduleNames[] = $module['name'];
            }
        }
    }

    protected function validateModule(array $module, string $ctx, array $existingNames): void
    {
        // Required name
        if (empty($module['name'])) {
            $this->error("{$ctx}: 'name' is required.");

            return;
        }

        // PascalCase
        if (! preg_match('/^[A-Z][a-zA-Z0-9]+$/', $module['name'])) {
            $this->error("{$ctx}: name '{$module['name']}' must be PascalCase (e.g. ProductCategory).");
        }

        // Duplicate module names
        if (in_array($module['name'], $existingNames)) {
            $this->error("{$ctx}: duplicate module name '{$module['name']}'.");
        }

        // Validate fields
        $fieldNames = [];
        foreach ($module['fields'] ?? [] as $j => $field) {
            $this->validateField($field, "{$ctx}.fields[{$j}]", $fieldNames);
            if (! empty($field['name'])) {
                $fieldNames[] = $field['name'];
            }
        }

        // Validate relationships
        foreach ($module['relationships'] ?? [] as $j => $rel) {
            $this->validateRelationship($rel, "{$ctx}.relationships[{$j}]");
        }

        // Validate computations
        foreach ($module['computations'] ?? [] as $j => $comp) {
            $this->validateComputation($comp, "{$ctx}.computations[{$j}]");
        }

        $this->validatePermissions($module['permissions'] ?? [], "{$ctx}.permissions");
        $this->validateWorkflow($module['workflow'] ?? [], $fieldNames, "{$ctx}.workflow");
        $this->validateTenancy($module['tenancy'] ?? [], $fieldNames, "{$ctx}.tenancy");
        $this->validateAudit($module['audit'] ?? [], "{$ctx}.audit");
    }

    protected function validateField(array $field, string $ctx, array $existingNames): void
    {
        if (empty($field['name'])) {
            $this->error("{$ctx}: field 'name' is required.");

            return;
        }

        if (in_array($field['name'], $existingNames)) {
            $this->error("{$ctx}: duplicate field name '{$field['name']}'.");
        }

        if (in_array($field['name'], ['id', 'created_at', 'updated_at', 'deleted_at'])) {
            $this->error("{$ctx}: '{$field['name']}' is reserved — do not declare it manually.");
        }

        if (! in_array($field['type'] ?? '', $this->allowedFieldTypes)) {
            $allowed = implode(', ', $this->allowedFieldTypes);
            $this->error("{$ctx}: unknown type '{$field['type']}'. Allowed: {$allowed}.");
        }

        if (($field['type'] ?? '') === 'enum' && empty($field['values'])) {
            $this->error("{$ctx}: enum fields require a 'values' list.");
        }
    }

    protected function validateRelationship(array $rel, string $ctx): void
    {
        if (empty($rel['type'])) {
            $this->error("{$ctx}: relationship 'type' is required.");
        } elseif (! in_array($rel['type'], $this->allowedRelationshipTypes)) {
            $allowed = implode(', ', $this->allowedRelationshipTypes);
            $this->error("{$ctx}: unknown relationship type '{$rel['type']}'. Allowed: {$allowed}.");
        }

        if (empty($rel['model'])) {
            $this->error("{$ctx}: relationship 'model' is required.");
        } elseif (! preg_match('/^[A-Z][a-zA-Z0-9]+$/', $rel['model'])) {
            $this->error("{$ctx}: relationship model '{$rel['model']}' must be PascalCase.");
        }

        if (in_array($rel['type'] ?? '', ['hasManyThrough', 'hasOneThrough']) && empty($rel['through'])) {
            $this->error("{$ctx}: '{$rel['type']}' requires 'through: ModelName'.");
        }
    }

    protected function validateComputation(array $comp, string $ctx): void
    {
        if (empty($comp['name'])) {
            $this->error("{$ctx}: computation 'name' is required.");
        }
        if (empty($comp['type'])) {
            $this->error("{$ctx}: computation 'type' is required (accessor|mutator|method).");
        }
        if (empty($comp['formula'])) {
            $this->error("{$ctx}: computation 'formula' is required.");
        }
    }

    protected function validatePermissions(array $permissions, string $ctx): void
    {
        $rules = $permissions['rules'] ?? [];
        if (! is_array($rules)) {
            $this->error("{$ctx}: rules must be an array.");

            return;
        }

        foreach ($rules as $i => $rule) {
            $action = $rule['action'] ?? null;
            if (! is_string($action) || $action === '') {
                $this->error("{$ctx}.rules[{$i}]: action is required.");

                continue;
            }

            if (! in_array($action, $this->allowedPolicyActions, true)) {
                $allowed = implode(', ', $this->allowedPolicyActions);
                $this->error("{$ctx}.rules[{$i}]: unknown action '{$action}'. Allowed: {$allowed}.");
            }

            $checks = $rule['checks'] ?? [];
            if (! is_array($checks) || empty($checks)) {
                $this->error("{$ctx}.rules[{$i}]: checks must be a non-empty array.");

                continue;
            }

            foreach ($checks as $check) {
                if (! is_string($check) || $check === '') {
                    $this->error("{$ctx}.rules[{$i}]: checks must contain non-empty strings.");

                    continue;
                }

                if (in_array($check, $this->allowedPolicyChecks, true)) {
                    continue;
                }

                if (str_starts_with($check, 'role:')) {
                    continue;
                }

                $allowedChecks = implode(', ', $this->allowedPolicyChecks);
                $this->error("{$ctx}.rules[{$i}]: unknown check '{$check}'. Allowed: {$allowedChecks}, role:xxx.");
            }
        }
    }

    protected function validateWorkflow(array $workflow, array $fieldNames, string $ctx): void
    {
        if (! ($workflow['enabled'] ?? false)) {
            return;
        }

        $statusField = $workflow['status_field'] ?? 'status';
        if (! in_array($statusField, $fieldNames, true)) {
            $this->error("{$ctx}: status_field '{$statusField}' must exist in module fields.");
        }

        $states = $workflow['states'] ?? [];
        if (! is_array($states) || empty($states)) {
            $this->error("{$ctx}: states must be a non-empty array when workflow is enabled.");

            return;
        }

        $initial = $workflow['initial'] ?? null;
        if (! is_string($initial) || ! in_array($initial, $states, true)) {
            $this->error("{$ctx}: initial state must be one of the declared states.");
        }

        $transitions = $workflow['transitions'] ?? [];
        if (! is_array($transitions)) {
            $this->error("{$ctx}: transitions must be an array.");

            return;
        }

        foreach ($transitions as $i => $transition) {
            $from = $transition['from'] ?? [];
            $to = $transition['to'] ?? null;

            if (! is_array($from) || empty($from)) {
                $this->error("{$ctx}.transitions[{$i}]: from must be a non-empty array.");

                continue;
            }

            foreach ($from as $fromState) {
                if (! in_array($fromState, $states, true)) {
                    $this->error("{$ctx}.transitions[{$i}]: from state '{$fromState}' is not declared in states.");
                }
            }

            if (! is_string($to) || ! in_array($to, $states, true)) {
                $this->error("{$ctx}.transitions[{$i}]: to state must be one of the declared states.");
            }
        }
    }

    protected function validateTenancy(array $tenancy, array $fieldNames, string $ctx): void
    {
        if (! ($tenancy['enabled'] ?? false)) {
            return;
        }

        $field = $tenancy['field'] ?? 'tenant_id';
        if (! in_array($field, $fieldNames, true)) {
            $this->error("{$ctx}: tenancy field '{$field}' must exist in module fields.");
        }
    }

    protected function validateAudit(array $audit, string $ctx): void
    {
        if (! ($audit['enabled'] ?? false)) {
            return;
        }

        $events = $audit['events'] ?? [];
        if (! is_array($events) || empty($events)) {
            $this->error("{$ctx}: events must be a non-empty array when audit is enabled.");

            return;
        }

        $allowed = ['created', 'updated', 'deleted'];
        foreach ($events as $event) {
            if (! in_array($event, $allowed, true)) {
                $all = implode(', ', $allowed);
                $this->error("{$ctx}: unsupported audit event '{$event}'. Allowed: {$all}.");
            }
        }
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    protected function error(string $message): void
    {
        $this->errors[] = $message;
    }
}
