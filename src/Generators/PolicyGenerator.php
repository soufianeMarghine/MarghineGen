<?php

namespace MarghineILabs\MarghineGen\Generators;

/**
 * Generates a Laravel Policy class for authorization.
 *
 * Produces: app/Policies/{ModelName}Policy.php
 *
 * Maps YAML 'permissions' definitions to policy methods.
 * Supports: authenticated, owner, role:xxx, member_or_owner
 */
class PolicyGenerator extends BaseGenerator
{
    protected function outputPath(array $module): string
    {
        return $this->appPath('app', 'Policies', $module['name'].'Policy.php');
    }

    protected function buildContent(array $module): string
    {
        $namespace = $this->namespace('Policies');
        $modelNs = $this->namespace('Models');
        $name = $module['name'];
        $varName = lcfirst($name);
        ['rules' => $rules, 'super_roles' => $superRoles] = $this->normalizePermissions($module['permissions'] ?? []);
        $methods = $this->buildPolicyMethods($rules, $name, $varName);
        $beforeMethod = $this->buildBeforeMethod($superRoles);

        $stub = $this->getStub('policy.stub');

        return $this->replacePlaceholders($stub, [
            'NAMESPACE' => $namespace,
            'MODEL_NAMESPACE' => $modelNs,
            'CLASS_NAME' => $name.'Policy',
            'MODEL_NAME' => $name,
            'VAR_NAME' => $varName,
            'BEFORE_METHOD' => $beforeMethod,
            'POLICY_METHODS' => $methods,
        ]);
    }

    protected function normalizePermissions(array $permissions): array
    {
        if (isset($permissions['rules']) && is_array($permissions['rules'])) {
            return [
                'rules' => $permissions['rules'],
                'super_roles' => is_array($permissions['super_roles'] ?? null) ? $permissions['super_roles'] : [],
            ];
        }

        if (array_is_list($permissions)) {
            $rules = [];
            foreach ($permissions as $perm) {
                if (! is_array($perm) || ! isset($perm['action'])) {
                    continue;
                }
                $checks = isset($perm['checks']) && is_array($perm['checks'])
                    ? $perm['checks']
                    : [$perm['check'] ?? 'authenticated'];
                $rules[] = [
                    'action' => $perm['action'],
                    'checks' => array_values(array_filter($checks, 'is_string')),
                ];
            }

            return ['rules' => $rules, 'super_roles' => []];
        }

        return ['rules' => [], 'super_roles' => []];
    }

    protected function buildPolicyMethods(array $rules, string $name, string $varName): string
    {
        if (empty($rules)) {
            return $this->buildDefaultMethods($name, $varName);
        }

        $methods = '';
        foreach ($rules as $rule) {
            $methods .= $this->buildMethod($rule['action'], $rule['checks'] ?? ['authenticated'], $name, $varName);
        }

        return $methods;
    }

    protected function buildMethod(string $action, array $checks, string $name, string $varName): string
    {
        $modelParam = in_array($action, ['viewAny', 'create'])
            ? ''
            : ", {$name} \${$varName}";

        $body = $this->buildAuthCheck($checks, $varName);

        return <<<PHP

    public function {$action}(User \$user{$modelParam}): bool
    {
        {$body}
    }
PHP;
    }

    protected function buildAuthCheck(array $checks, string $varName): string
    {
        $conditions = [];

        foreach ($checks as $check) {
            $condition = $this->conditionForCheck((string) $check, $varName);
            if ($condition !== null) {
                $conditions[] = $condition;
            }
        }

        if (empty($conditions)) {
            return 'return false; // TODO: define authorization logic';
        }

        return 'return '.implode("\n            || ", $conditions).';';
    }

    protected function conditionForCheck(string $check, string $varName): ?string
    {
        return match (true) {
            $check === 'authenticated' => '$user !== null',
            $check === 'owner' => "\$user->id === \${$varName}->user_id",
            $check === 'tenant' => "data_get(\$user, 'tenant_id') !== null && data_get(\$user, 'tenant_id') === \${$varName}->tenant_id",
            $check === 'owner_or_tenant' => "\$user->id === \${$varName}->user_id || (data_get(\$user, 'tenant_id') !== null && data_get(\$user, 'tenant_id') === \${$varName}->tenant_id)",
            $check === 'member_or_owner' => "\$user->id === \${$varName}->user_id || \${$varName}->members()->where('user_id', \$user->id)->exists()",
            str_starts_with($check, 'role:') => "\$user->hasRole('".substr($check, 5)."')",
            default => null,
        };
    }

    protected function buildBeforeMethod(array $superRoles): string
    {
        $roles = array_values(array_filter($superRoles, 'is_string'));
        if (empty($roles)) {
            return '';
        }

        $roleChecks = implode(' || ', array_map(fn (string $role) => "\$user->hasRole('{$role}')", $roles));

        return <<<PHP


    public function before(User \$user, string \$ability): ?bool
    {
        if ({$roleChecks}) {
            return true;
        }

        return null;
    }
PHP;
    }

    protected function buildDefaultMethods(string $name, string $varName): string
    {
        $actions = [
            ['viewAny', ['authenticated']],
            ['view', ['authenticated']],
            ['create', ['authenticated']],
            ['update', ['owner']],
            ['delete', ['owner']],
        ];
        $out = '';
        foreach ($actions as [$action, $checks]) {
            $out .= $this->buildMethod($action, $checks, $name, $varName);
        }

        return $out;
    }
}
