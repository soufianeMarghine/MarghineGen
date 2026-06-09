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
        $teamsEnabled = true;
        $teamId = 1;

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        if ($teamsEnabled && $teamId !== null && function_exists('setPermissionsTeamId')) {
            setPermissionsTeamId($teamId);
        }

        foreach (array (
  0 => 'order.viewAny',
  1 => 'order.view',
  2 => 'order.create',
  3 => 'order.update',
  4 => 'order.delete',
) as $ability) {
            \Spatie\Permission\Models\Permission::findOrCreate($ability, $guardName);
        }

        foreach (array (
  'admin' => 
  array (
    0 => 'order.create',
    1 => 'order.update',
    2 => 'order.delete',
  ),
  'super_admin' => 
  array (
    0 => 'order.viewAny',
    1 => 'order.view',
    2 => 'order.create',
    3 => 'order.update',
    4 => 'order.delete',
  ),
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