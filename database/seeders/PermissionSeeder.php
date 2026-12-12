<?php

namespace Database\Seeders;

use App\Enums\AdminRole;
use App\Support\AdminPermissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Safe to run repeatedly:
 *  - missing permissions are created, none are ever deleted (removed ones are only reported)
 *  - Super Administrator always holds every permission
 *  - other roles get their defaults only when first created; afterwards they only receive
 *    permissions that are brand new in this run, so manual changes in the admin are kept
 */
class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        $guard = AdminRole::GUARD;
        $all = AdminPermissions::all();

        $bad = AdminPermissions::unmatchedPatterns();
        if ($bad) {
            throw new \RuntimeException('Role patterns match no permission: ' . implode('; ', $bad));
        }

        $created = [];
        foreach ($all as $name) {
            $permission = Permission::findOrCreate($name, $guard);
            if ($permission->wasRecentlyCreated) {
                $created[] = $name;
            }
        }

        foreach (AdminPermissions::roles() as $roleName => $definition) {
            $role = Role::findOrCreate($roleName, $guard);
            $defaults = AdminPermissions::resolve($definition, $all);

            if ($roleName === AdminRole::SuperAdministrator->value) {
                $role->syncPermissions($all);
            } elseif ($role->wasRecentlyCreated) {
                $role->syncPermissions($defaults);
            } elseif ($new = array_values(array_intersect($defaults, $created))) {
                $role->givePermissionTo($new);
            }
        }

        $registrar->forgetCachedPermissions();

        $stale = Permission::where('guard_name', $guard)->whereNotIn('name', $all)->pluck('name')->all();

        $this->command?->info(sprintf(
            'Permissions: %d total, %d new. Roles: %d.',
            count($all), count($created), count(AdminPermissions::roles())
        ));

        if ($stale) {
            $this->command?->warn('Permissions in the database but not in the catalogue (not deleted): ' . implode(', ', $stale));
        }
    }
}