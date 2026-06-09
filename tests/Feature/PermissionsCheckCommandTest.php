<?php

use Illuminate\Console\Command;
use Spatie\Permission\PermissionServiceProvider;

function makePermissionsSchema(string $guard = 'web'): string
{
    return <<<YAML
project:
  name: "Permissions Check Test"
settings:
  auth:
    driver: sanctum
    guard: web
  permissions:
    guard: {$guard}
    teams_enabled: false
modules:
  - name: Order
    fields:
      - name: status
        type: string
    permissions:
      matrix:
        viewAny: [authenticated]
        update: [role:admin]
YAML;
}

test('permissions check fails when schema file does not exist', function () {
    $missing = sys_get_temp_dir().'/marghinegen-missing-'.uniqid('', true).'.yml';

    $this->artisan('marghineGen:permissions:check', ['schema' => $missing])
        ->expectsOutputToContain('Schema file not found')
        ->assertExitCode(Command::FAILURE);
});

test('permissions check strict mode behavior depends on warning level and environment', function () {
    $schemaPath = sys_get_temp_dir().'/marghinegen-schema-'.uniqid('', true).'.yml';
    file_put_contents($schemaPath, makePermissionsSchema('api'));

    try {
        $nonStrict = $this->artisan('marghineGen:permissions:check', ['schema' => $schemaPath]);
        $strict = $this->artisan('marghineGen:permissions:check', ['schema' => $schemaPath, '--strict' => true]);

        if (class_exists(PermissionServiceProvider::class)) {
            $nonStrict
                ->expectsOutputToContain('Guard mismatch')
                ->expectsOutputToContain('Completed with warnings')
                ->assertExitCode(Command::SUCCESS);

            $strict
                ->expectsOutputToContain('Guard mismatch')
                ->expectsOutputToContain('Strict mode failed due to warnings')
                ->assertExitCode(Command::FAILURE);
        } else {
            $nonStrict->assertExitCode(Command::FAILURE);
            $strict->assertExitCode(Command::FAILURE);
        }
    } finally {
        if (file_exists($schemaPath)) {
            unlink($schemaPath);
        }
    }
});

test('permissions check prints expected and runtime guard/teams values', function () {
    $schemaPath = sys_get_temp_dir().'/marghinegen-schema-'.uniqid('', true).'.yml';
    file_put_contents($schemaPath, makePermissionsSchema('web'));

    config()->set('permission.defaults.guard', 'api');
    config()->set('permission.teams', true);

    try {
        $result = $this->artisan('marghineGen:permissions:check', ['schema' => $schemaPath]);

        if (class_exists(PermissionServiceProvider::class)) {
            $result
                ->expectsOutputToContain("Guard mismatch: schema expects 'web', runtime permission.defaults.guard is 'api'.")
                ->expectsOutputToContain('Teams mismatch: schema expects false, runtime permission.teams is true.')
                ->assertExitCode(Command::SUCCESS);
        } else {
            $result->assertExitCode(Command::FAILURE);
        }
    } finally {
        if (file_exists($schemaPath)) {
            unlink($schemaPath);
        }
    }
});
