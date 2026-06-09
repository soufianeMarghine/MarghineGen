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
  0 => 'customer.viewAny',
  1 => 'customer.view',
  2 => 'customer.create',
  3 => 'customer.update',
  4 => 'customer.delete',
  5 => 'deal.viewAny',
  6 => 'deal.view',
  7 => 'deal.create',
  8 => 'deal.update',
  9 => 'deal.delete',
  10 => 'activity.viewAny',
  11 => 'activity.view',
  12 => 'activity.create',
  13 => 'activity.update',
  14 => 'activity.delete',
) as $ability) {
            \Spatie\Permission\Models\Permission::findOrCreate($ability, $guardName);
        }

        foreach (array (
  'admin' => 
  array (
    0 => 'customer.create',
    1 => 'customer.update',
    2 => 'customer.delete',
    3 => 'deal.create',
    4 => 'deal.update',
    5 => 'deal.delete',
    6 => 'activity.update',
    7 => 'activity.delete',
  ),
  'super_admin' => 
  array (
    0 => 'customer.viewAny',
    1 => 'customer.view',
    2 => 'customer.create',
    3 => 'customer.update',
    4 => 'customer.delete',
    5 => 'deal.viewAny',
    6 => 'deal.view',
    7 => 'deal.create',
    8 => 'deal.update',
    9 => 'deal.delete',
    10 => 'activity.viewAny',
    11 => 'activity.view',
    12 => 'activity.create',
    13 => 'activity.update',
    14 => 'activity.delete',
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