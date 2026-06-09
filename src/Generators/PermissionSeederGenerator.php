<?php

namespace MarghineILabs\MarghineGen\Generators;

use MarghineILabs\MarghineGen\GeneratedFile;

/**
 * Generates a central permissions seeder from module permission matrices.
 *
 * Produces:
 *   database/seeders/PermissionsSeeder.php
 *   database/seeders/DatabaseSeeder.php (ensures call registration)
 */
class PermissionSeederGenerator
{
    protected array $config;

    protected array $globalSchema;

    public function __construct(array $config, array $globalSchema)
    {
        $this->config = $config;
        $this->globalSchema = $globalSchema;
    }

    public function generate(): GeneratedFile
    {
        $path = ($this->config['output_path'] ?? base_path()).'/database/seeders/PermissionsSeeder.php';
        $content = $this->buildContent();
        $isDryRun = $this->globalSchema['_options']['dry_run'] ?? false;

        if (! $isDryRun) {
            $dir = dirname($path);
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            file_put_contents($path, $content);
            $this->ensureDatabaseSeederCallsPermissions();
        }

        return new GeneratedFile($path, $content, self::class, ! $isDryRun);
    }

    protected function buildContent(): string
    {
        [$abilities, $roleGrants] = $this->collectPermissionData();
        $abilitiesExport = var_export($abilities, true);
        $roleGrantsExport = var_export($roleGrants, true);
        $guardName = $this->resolveGuardName();
        $teamsEnabled = $this->resolveTeamsEnabled();
        $teamId = $this->resolveTeamId();
        $guardExport = var_export($guardName, true);
        $teamsEnabledExport = $teamsEnabled ? 'true' : 'false';
        $teamIdExport = var_export($teamId, true);

        return <<<PHP
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * PermissionsSeeder
 *
 * Syncs module abilities and role grants generated from MarghineGen permission matrices.
 */
class PermissionsSeeder extends Seeder
{
    public function run(): void
    {
        if (! class_exists(\Spatie\Permission\PermissionRegistrar::class)
            || ! class_exists(\Spatie\Permission\Models\Permission::class)
            || ! class_exists(\Spatie\Permission\Models\Role::class)) {
            return;
        }

        \$guardName = {$guardExport};
        \$teamsEnabled = {$teamsEnabledExport};
        \$teamId = {$teamIdExport};

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        if (\$teamsEnabled && \$teamId !== null && function_exists('setPermissionsTeamId')) {
            setPermissionsTeamId(\$teamId);
        }

        foreach ({$abilitiesExport} as \$ability) {
            \Spatie\Permission\Models\Permission::findOrCreate(\$ability, \$guardName);
        }

        foreach ({$roleGrantsExport} as \$roleName => \$grants) {
            if (empty(\$grants)) {
                continue;
            }

            \$role = \Spatie\Permission\Models\Role::findOrCreate(\$roleName, \$guardName);
            \$role->syncPermissions(\$grants);
        }

        // <marghinegen-preserve:permissions-seeder-run>
        // Add custom permission seeding logic here. This block is preserved on --force regeneration.
        // </marghinegen-preserve:permissions-seeder-run>
    }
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

    protected function resolveTeamsEnabled(): bool
    {
        $settings = $this->globalSchema['settings'] ?? [];
        $permissions = $settings['permissions'] ?? [];

        return (bool) ($permissions['teams_enabled'] ?? false);
    }

    protected function resolveTeamId(): mixed
    {
        $settings = $this->globalSchema['settings'] ?? [];
        $permissions = $settings['permissions'] ?? [];

        return $permissions['team_id'] ?? null;
    }

    protected function collectPermissionData(): array
    {
        $abilities = [];
        $roleGrants = [];

        foreach (($this->globalSchema['modules'] ?? []) as $module) {
            $permissions = $module['permissions'] ?? [];
            $rules = is_array($permissions['rules'] ?? null) ? $permissions['rules'] : [];
            $superRoles = is_array($permissions['super_roles'] ?? null) ? $permissions['super_roles'] : [];
            $moduleSlug = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $module['name'] ?? 'module'));

            $moduleAbilities = [];
            foreach ($rules as $rule) {
                $action = $rule['action'] ?? null;
                if (! is_string($action) || $action === '') {
                    continue;
                }

                $ability = $moduleSlug.'.'.$action;
                $abilities[] = $ability;
                $moduleAbilities[] = $ability;

                foreach (($rule['checks'] ?? []) as $check) {
                    if (! is_string($check) || ! str_starts_with($check, 'role:')) {
                        continue;
                    }

                    $roleName = substr($check, 5);
                    if ($roleName === '') {
                        continue;
                    }

                    $roleGrants[$roleName] ??= [];
                    $roleGrants[$roleName][] = $ability;
                }
            }

            $moduleAbilities = array_values(array_unique($moduleAbilities));
            foreach ($superRoles as $superRole) {
                if (! is_string($superRole) || $superRole === '') {
                    continue;
                }

                $roleGrants[$superRole] ??= [];
                $roleGrants[$superRole] = array_values(array_unique(array_merge($roleGrants[$superRole], $moduleAbilities)));
            }
        }

        $abilities = array_values(array_unique($abilities));
        foreach ($roleGrants as &$grants) {
            $grants = array_values(array_unique($grants));
        }

        return [$abilities, $roleGrants];
    }

    protected function ensureDatabaseSeederCallsPermissions(): void
    {
        $path = ($this->config['output_path'] ?? base_path()).'/database/seeders/DatabaseSeeder.php';

        if (! file_exists($path)) {
            $this->writeDefaultDatabaseSeeder($path);

            return;
        }

        $content = file_get_contents($path);
        if (! is_string($content) || $content === '') {
            $this->writeDefaultDatabaseSeeder($path);

            return;
        }

        if (str_contains($content, 'PermissionsSeeder::class')) {
            return;
        }

        if (! str_contains($content, 'public function run(): void')) {
            $this->writeDefaultDatabaseSeeder($path);

            return;
        }

        $updated = preg_replace(
            '/(public function run\(\): void\s*\{\s*)/',
            "$1\n        \$this->call(PermissionsSeeder::class);\n",
            $content,
            1
        );

        if (! is_string($updated) || $updated === '') {
            $this->writeDefaultDatabaseSeeder($path);

            return;
        }

        file_put_contents($path, $updated);
    }

    protected function writeDefaultDatabaseSeeder(string $path): void
    {
        $dir = dirname($path);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $content = <<<'PHP'
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PermissionsSeeder::class);

        // <marghinegen-preserve:database-seeder-run>
        // Add custom seeder registrations here. This block is preserved on --force regeneration.
        // </marghinegen-preserve:database-seeder-run>
    }
}
PHP;

        file_put_contents($path, $content);
    }
}
