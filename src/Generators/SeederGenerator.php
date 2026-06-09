<?php

namespace MarghineILabs\MarghineGen\Generators;

/**
 * Generates a DatabaseSeeder for a single module.
 *
 * Produces: database/seeders/{ModelName}Seeder.php
 */
class SeederGenerator extends BaseGenerator
{
    protected function outputPath(array $module): string
    {
        return $this->appPath('database', 'seeders', $module['name'].'Seeder.php');
    }

    protected function buildContent(array $module): string
    {
        $modelNs = $this->namespace('Models');
        $name = $module['name'];
        $permissionSyncBlock = $this->buildPermissionSyncBlock($module);

        $stub = $this->getStub('seeder.stub');

        return $this->replacePlaceholders($stub, [
            'MODEL_NAMESPACE' => $modelNs,
            'CLASS_NAME' => $name.'Seeder',
            'MODEL_NAME' => $name,
            'PERMISSION_SYNC_BLOCK' => $permissionSyncBlock,
        ]);
    }

    protected function buildPermissionSyncBlock(array $module): string
    {
        $permissions = $module['permissions'] ?? [];
        $rules = is_array($permissions['rules'] ?? null) ? $permissions['rules'] : [];
        $superRoles = is_array($permissions['super_roles'] ?? null) ? $permissions['super_roles'] : [];

        if (empty($rules)) {
            return '        // No permissions declared for this module.';
        }

        $moduleSlug = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $module['name']));
        $abilities = [];
        $roleAbilityMap = [];

        foreach ($rules as $rule) {
            $action = $rule['action'] ?? null;
            if (! is_string($action) || $action === '') {
                continue;
            }

            $ability = $moduleSlug.'.'.$action;
            $abilities[] = $ability;

            $checks = is_array($rule['checks'] ?? null) ? $rule['checks'] : [];
            foreach ($checks as $check) {
                if (! is_string($check) || ! str_starts_with($check, 'role:')) {
                    continue;
                }

                $roleName = substr($check, 5);
                if ($roleName === '') {
                    continue;
                }

                $roleAbilityMap[$roleName] ??= [];
                $roleAbilityMap[$roleName][] = $ability;
            }
        }

        $abilities = array_values(array_unique($abilities));
        foreach ($superRoles as $superRole) {
            if (! is_string($superRole) || $superRole === '') {
                continue;
            }

            $roleAbilityMap[$superRole] = array_values(array_unique(array_merge($roleAbilityMap[$superRole] ?? [], $abilities)));
        }

        foreach ($roleAbilityMap as &$roleAbilities) {
            $roleAbilities = array_values(array_unique($roleAbilities));
        }

        $abilitiesExport = var_export($abilities, true);
        $roleMapExport = var_export($roleAbilityMap, true);
        $guardName = $this->resolveGuardName();
        $guardExport = var_export($guardName, true);

        return <<<PHP
        // Sync module permissions and role grants when Spatie Permission is installed.
        if (! class_exists(\Spatie\Permission\Models\Permission::class) || ! class_exists(\Spatie\Permission\Models\Role::class)) {
            return;
        }

        \$guardName = {$guardExport};

        foreach ({$abilitiesExport} as \$ability) {
            \Spatie\Permission\Models\Permission::findOrCreate(\$ability, \$guardName);
        }

        foreach ({$roleMapExport} as \$roleName => \$grants) {
            if (empty(\$grants)) {
                continue;
            }

            \$role = \Spatie\Permission\Models\Role::findOrCreate(\$roleName, \$guardName);
            \$role->givePermissionTo(\$grants);
        }
PHP;
    }

    protected function resolveGuardName(): string
    {
        $settings = $this->globalSchema['settings'] ?? [];
        $permissions = $settings['permissions'] ?? [];

        if (is_string($permissions['guard'] ?? null) && $permissions['guard'] !== '') {
            return $permissions['guard'];
        }

        $auth = $settings['auth'] ?? [];

        if (is_string($auth['guard'] ?? null) && $auth['guard'] !== '') {
            return $auth['guard'];
        }

        return 'web';
    }
}
