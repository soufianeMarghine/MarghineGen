<?php

namespace MarghineILabs\MarghineGen\Console\Commands;

use Illuminate\Console\Command;
use MarghineILabs\MarghineGen\Parsers\YamlParser;
use Spatie\Permission\PermissionServiceProvider;

/**
 * php artisan marghineGen:permissions:check [schema] [--strict]
 * Validate runtime Spatie Permission alignment with generated schema settings.
 */
class PermissionsCheckCommand extends Command
{
    protected $signature = 'marghineGen:permissions:check
                            {schema? : Path to your YAML blueprint file (default: schema.yml)}
                            {--strict : Return non-zero exit code when warnings are found}';

    protected $description = 'Check Spatie Permission runtime config (guard, teams, seeders) against MarghineGen settings';

    public function handle(): int
    {
        $schemaArg = (string) ($this->argument('schema') ?? 'schema.yml');
        $schemaPath = $this->resolveSchemaPath($schemaArg);

        if (! file_exists($schemaPath)) {
            $this->error("Schema file not found: {$schemaPath}");

            return self::FAILURE;
        }

        try {
            $schema = (new YamlParser)->parse($schemaPath);
        } catch (\Throwable $e) {
            $this->error('Unable to parse schema: '.$e->getMessage());

            return self::FAILURE;
        }

        $expectedGuard = $this->expectedGuard($schema);
        $expectedTeamsEnabled = $this->expectedTeamsEnabled($schema);
        $expectedTeamId = $schema['settings']['permissions']['team_id'] ?? null;

        $warnings = [];
        $errors = [];

        if (! class_exists(PermissionServiceProvider::class)) {
            $errors[] = 'Spatie Permission package is not installed (missing PermissionServiceProvider).';
        }

        if (! $this->laravel->configurationIsCached() && ! file_exists(config_path('permission.php'))) {
            $warnings[] = 'permission.php config file is missing. Run: php artisan vendor:publish --provider="Spatie\\Permission\\PermissionServiceProvider"';
        }

        $actualGuard = (string) config('permission.defaults.guard', 'web');
        $actualTeamsEnabled = (bool) config('permission.teams', false);

        if ($actualGuard !== $expectedGuard) {
            $warnings[] = "Guard mismatch: schema expects '{$expectedGuard}', runtime permission.defaults.guard is '{$actualGuard}'.";
        }

        if ($actualTeamsEnabled !== $expectedTeamsEnabled) {
            $schemaTeams = $expectedTeamsEnabled ? 'true' : 'false';
            $runtimeTeams = $actualTeamsEnabled ? 'true' : 'false';
            $warnings[] = "Teams mismatch: schema expects {$schemaTeams}, runtime permission.teams is {$runtimeTeams}.";
        }

        if ($expectedTeamsEnabled && $expectedTeamId === null) {
            $warnings[] = 'Teams are enabled in schema but settings.permissions.team_id is null. Generated seeders will not scope setPermissionsTeamId().';
        }

        if (! empty($schema['modules'])) {
            $hasPermissionRules = false;
            foreach ($schema['modules'] as $module) {
                if (! empty($module['permissions']['rules'] ?? [])) {
                    $hasPermissionRules = true;
                    break;
                }
            }

            if ($hasPermissionRules) {
                if (! file_exists(base_path('database/seeders/PermissionsSeeder.php'))) {
                    $warnings[] = 'database/seeders/PermissionsSeeder.php is missing. Regenerate with marghineGen:generate.';
                }

                $databaseSeederPath = base_path('database/seeders/DatabaseSeeder.php');
                if (file_exists($databaseSeederPath)) {
                    $dbSeeder = file_get_contents($databaseSeederPath);
                    if (! is_string($dbSeeder) || ! str_contains($dbSeeder, 'PermissionsSeeder::class')) {
                        $warnings[] = 'DatabaseSeeder does not call PermissionsSeeder::class.';
                    }
                } else {
                    $warnings[] = 'database/seeders/DatabaseSeeder.php is missing.';
                }
            }
        }

        $this->line('');
        $this->line('  <fg=cyan;options=bold>Permissions Health Check</>');
        $this->line("  Schema : <comment>{$schemaPath}</comment>");
        $this->line("  Guard  : expected <comment>{$expectedGuard}</comment>, runtime <comment>{$actualGuard}</comment>");
        $this->line('  Teams  : expected <comment>'.($expectedTeamsEnabled ? 'true' : 'false').'</comment>, runtime <comment>'.($actualTeamsEnabled ? 'true' : 'false').'</comment>');

        if ($expectedTeamsEnabled) {
            $this->line('  TeamId : <comment>'.($expectedTeamId === null ? 'null' : (string) $expectedTeamId).'</comment>');
        }

        if (! empty($errors)) {
            $this->line('');
            foreach ($errors as $error) {
                $this->line("  <fg=red>✗</> {$error}");
            }

            return self::FAILURE;
        }

        if (! empty($warnings)) {
            $this->line('');
            foreach ($warnings as $warning) {
                $this->line("  <fg=yellow>!</> {$warning}");
            }

            if ($this->option('strict')) {
                $this->line("\n  <fg=red;options=bold>Strict mode failed due to warnings.</>");

                return self::FAILURE;
            }

            $this->line("\n  <fg=yellow;options=bold>Completed with warnings.</>");

            return self::SUCCESS;
        }

        $this->line("\n  <fg=green;options=bold>✓ Permission runtime is aligned with schema settings.</>");

        return self::SUCCESS;
    }

    protected function resolveSchemaPath(string $path): string
    {
        if (str_starts_with($path, '/') || (strlen($path) > 1 && $path[1] === ':')) {
            return $path;
        }

        return base_path($path);
    }

    protected function expectedGuard(array $schema): string
    {
        $settings = $schema['settings'] ?? [];
        $permissions = $settings['permissions'] ?? [];
        $auth = $settings['auth'] ?? [];

        if (is_string($permissions['guard'] ?? null) && $permissions['guard'] !== '') {
            return $permissions['guard'];
        }

        if (is_string($auth['guard'] ?? null) && $auth['guard'] !== '') {
            return $auth['guard'];
        }

        return 'web';
    }

    protected function expectedTeamsEnabled(array $schema): bool
    {
        return (bool) (($schema['settings']['permissions']['teams_enabled'] ?? false));
    }
}
