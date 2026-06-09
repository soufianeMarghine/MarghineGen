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

        $guardName = 'web';
        $teamsEnabled = false;
        $teamId = NULL;

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        if ($teamsEnabled && $teamId !== null && function_exists('setPermissionsTeamId')) {
            setPermissionsTeamId($teamId);
        }

        foreach (array (
  0 => 'project.viewAny',
  1 => 'project.view',
  2 => 'project.create',
  3 => 'project.update',
  4 => 'project.delete',
  5 => 'task.viewAny',
  6 => 'task.view',
  7 => 'task.create',
  8 => 'task.update',
  9 => 'task.delete',
  10 => 'comment.viewAny',
  11 => 'comment.view',
  12 => 'comment.create',
  13 => 'comment.update',
  14 => 'comment.delete',
) as $ability) {
            \Spatie\Permission\Models\Permission::findOrCreate($ability, $guardName);
        }

        foreach (array (
) as $roleName => $grants) {
            if (empty($grants)) {
                continue;
            }

            $role = \Spatie\Permission\Models\Role::findOrCreate($roleName, $guardName);
            $role->syncPermissions($grants);
        }

        // <marghinegen-preserve:permissions-seeder-run>
        // Add custom permission seeding logic here. This block is preserved on --force regeneration.
        // </marghinegen-preserve:permissions-seeder-run>
    }
}