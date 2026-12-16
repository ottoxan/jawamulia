<?php

namespace Database\Seeders;

use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

class ShieldSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $tenants = '[]';
        $users = '[]';
        $userTenantPivot = '[]';
        $rolesWithPermissions = '[{"name":"super_admin","guard_name":"web","permissions":["ViewAny:Role","View:Role","Create:Role","Update:Role","Delete:Role","DeleteAny:Role","Restore:Role","ForceDelete:Role","ForceDeleteAny:Role","RestoreAny:Role","Replicate:Role","Reorder:Role","ViewAny:Employee","View:Employee","Create:Employee","Update:Employee","Delete:Employee","DeleteAny:Employee","Restore:Employee","ForceDelete:Employee","ForceDeleteAny:Employee","RestoreAny:Employee","Replicate:Employee","Reorder:Employee","ViewAny:MaterialStock","View:MaterialStock","Create:MaterialStock","Update:MaterialStock","Delete:MaterialStock","DeleteAny:MaterialStock","Restore:MaterialStock","ForceDelete:MaterialStock","ForceDeleteAny:MaterialStock","RestoreAny:MaterialStock","Replicate:MaterialStock","Reorder:MaterialStock","ViewAny:MaterialTransaction","View:MaterialTransaction","Create:MaterialTransaction","Update:MaterialTransaction","Delete:MaterialTransaction","DeleteAny:MaterialTransaction","Restore:MaterialTransaction","ForceDelete:MaterialTransaction","ForceDeleteAny:MaterialTransaction","RestoreAny:MaterialTransaction","Replicate:MaterialTransaction","Reorder:MaterialTransaction","ViewAny:Material","View:Material","Create:Material","Update:Material","Delete:Material","DeleteAny:Material","Restore:Material","ForceDelete:Material","ForceDeleteAny:Material","RestoreAny:Material","Replicate:Material","Reorder:Material","ViewAny:WorkingStation","View:WorkingStation","Create:WorkingStation","Update:WorkingStation","Delete:WorkingStation","DeleteAny:WorkingStation","Restore:WorkingStation","ForceDelete:WorkingStation","ForceDeleteAny:WorkingStation","RestoreAny:WorkingStation","Replicate:WorkingStation","Reorder:WorkingStation","ViewAny:Product","View:Product","Create:Product","Update:Product","Delete:Product","DeleteAny:Product","Restore:Product","ForceDelete:Product","ForceDeleteAny:Product","RestoreAny:Product","Replicate:Product","Reorder:Product","ViewAny:ProductStock","View:ProductStock","Create:ProductStock","Update:ProductStock","Delete:ProductStock","DeleteAny:ProductStock","Restore:ProductStock","ForceDelete:ProductStock","ForceDeleteAny:ProductStock","RestoreAny:ProductStock","Replicate:ProductStock","Reorder:ProductStock","ViewAny:ProductTransaction","View:ProductTransaction","Create:ProductTransaction","Update:ProductTransaction","Delete:ProductTransaction","DeleteAny:ProductTransaction","Restore:ProductTransaction","ForceDelete:ProductTransaction","ForceDeleteAny:ProductTransaction","RestoreAny:ProductTransaction","Replicate:ProductTransaction","Reorder:ProductTransaction","ViewAny:PackingDay","View:PackingDay","Create:PackingDay","Update:PackingDay","Delete:PackingDay","DeleteAny:PackingDay","Restore:PackingDay","ForceDelete:PackingDay","ForceDeleteAny:PackingDay","RestoreAny:PackingDay","Replicate:PackingDay","Reorder:PackingDay","ViewAny:ProductionDay","View:ProductionDay","Create:ProductionDay","Update:ProductionDay","Delete:ProductionDay","DeleteAny:ProductionDay","Restore:ProductionDay","ForceDelete:ProductionDay","ForceDeleteAny:ProductionDay","RestoreAny:ProductionDay","Replicate:ProductionDay","Reorder:ProductionDay","ViewAny:ProductionRate","View:ProductionRate","Create:ProductionRate","Update:ProductionRate","Delete:ProductionRate","DeleteAny:ProductionRate","Restore:ProductionRate","ForceDelete:ProductionRate","ForceDeleteAny:ProductionRate","RestoreAny:ProductionRate","Replicate:ProductionRate","Reorder:ProductionRate","ViewAny:ProductionStandards","View:ProductionStandards","Create:ProductionStandards","Update:ProductionStandards","Delete:ProductionStandards","DeleteAny:ProductionStandards","Restore:ProductionStandards","ForceDelete:ProductionStandards","ForceDeleteAny:ProductionStandards","RestoreAny:ProductionStandards","Replicate:ProductionStandards","Reorder:ProductionStandards","ViewAny:ProductionPayout","View:ProductionPayout","Create:ProductionPayout","Update:ProductionPayout","Delete:ProductionPayout","DeleteAny:ProductionPayout","Restore:ProductionPayout","ForceDelete:ProductionPayout","ForceDeleteAny:ProductionPayout","RestoreAny:ProductionPayout","Replicate:ProductionPayout","Reorder:ProductionPayout"]},{"name":"mkt_admin","guard_name":"web","permissions":["ViewAny:Product","View:Product","ViewAny:ProductStock","View:ProductStock","ViewAny:ProductTransaction","View:ProductTransaction"]},{"name":"aux_admin","guard_name":"web","permissions":["ViewAny:MaterialStock","View:MaterialStock","ViewAny:MaterialTransaction","View:MaterialTransaction","Create:MaterialTransaction","Update:MaterialTransaction","Delete:MaterialTransaction","DeleteAny:MaterialTransaction","Restore:MaterialTransaction","ForceDelete:MaterialTransaction","ForceDeleteAny:MaterialTransaction","RestoreAny:MaterialTransaction","Replicate:MaterialTransaction","Reorder:MaterialTransaction","ViewAny:Material","View:Material"]},{"name":"raw_admin","guard_name":"web","permissions":["ViewAny:MaterialStock","View:MaterialStock","ViewAny:MaterialTransaction","View:MaterialTransaction","Create:MaterialTransaction","Update:MaterialTransaction","Delete:MaterialTransaction","DeleteAny:MaterialTransaction","Restore:MaterialTransaction","ForceDelete:MaterialTransaction","ForceDeleteAny:MaterialTransaction","RestoreAny:MaterialTransaction","Replicate:MaterialTransaction","Reorder:MaterialTransaction","ViewAny:Material","View:Material"]},{"name":"prod_admin","guard_name":"web","permissions":["ViewAny:MaterialStock","View:MaterialStock","ViewAny:MaterialTransaction","View:MaterialTransaction","ViewAny:Material","View:Material","ViewAny:Product","View:Product","ViewAny:ProductStock","View:ProductStock","ViewAny:ProductTransaction","View:ProductTransaction","ViewAny:PackingDay","View:PackingDay","Create:PackingDay","Update:PackingDay","Delete:PackingDay","DeleteAny:PackingDay","Restore:PackingDay","ForceDelete:PackingDay","ForceDeleteAny:PackingDay","RestoreAny:PackingDay","Replicate:PackingDay","Reorder:PackingDay","ViewAny:ProductionDay","View:ProductionDay","Create:ProductionDay","Update:ProductionDay","Delete:ProductionDay","DeleteAny:ProductionDay","Restore:ProductionDay","ForceDelete:ProductionDay","ForceDeleteAny:ProductionDay","RestoreAny:ProductionDay","Replicate:ProductionDay","Reorder:ProductionDay","ViewAny:ProductionRate","View:ProductionRate","Create:ProductionRate","Update:ProductionRate","Delete:ProductionRate","DeleteAny:ProductionRate","ViewAny:ProductionStandards","View:ProductionStandards","ViewAny:ProductionPayout","View:ProductionPayout","Update:ProductionPayout"]},{"name":"karyawan","guard_name":"web","permissions":[]}]';
        $directPermissions = '[]';

        // 1. Seed tenants first (if present)
        if (! blank($tenants) && $tenants !== '[]') {
            static::seedTenants($tenants);
        }

        // 2. Seed roles with permissions
        static::makeRolesWithPermissions($rolesWithPermissions);

        // 3. Seed direct permissions
        static::makeDirectPermissions($directPermissions);

        // 4. Seed users with their roles/permissions (if present)
        if (! blank($users) && $users !== '[]') {
            static::seedUsers($users);
        }

        // 5. Seed user-tenant pivot (if present)
        if (! blank($userTenantPivot) && $userTenantPivot !== '[]') {
            static::seedUserTenantPivot($userTenantPivot);
        }

        $this->command->info('Shield Seeding Completed.');
    }

    protected static function seedTenants(string $tenants): void
    {
        if (blank($tenantData = json_decode($tenants, true))) {
            return;
        }

        $tenantModel = '';
        if (blank($tenantModel)) {
            return;
        }

        foreach ($tenantData as $tenant) {
            $tenantModel::firstOrCreate(
                ['id' => $tenant['id']],
                $tenant
            );
        }
    }

    protected static function seedUsers(string $users): void
    {
        if (blank($userData = json_decode($users, true))) {
            return;
        }

        $userModel = 'App\Models\User';
        $tenancyEnabled = false;

        foreach ($userData as $data) {
            // Extract role/permission data before creating user
            $roles = $data['roles'] ?? [];
            $permissions = $data['permissions'] ?? [];
            $tenantRoles = $data['tenant_roles'] ?? [];
            $tenantPermissions = $data['tenant_permissions'] ?? [];
            unset($data['roles'], $data['permissions'], $data['tenant_roles'], $data['tenant_permissions']);

            $user = $userModel::firstOrCreate(
                ['email' => $data['email']],
                $data
            );

            // Handle tenancy mode - sync roles/permissions per tenant
            if ($tenancyEnabled && (! empty($tenantRoles) || ! empty($tenantPermissions))) {
                foreach ($tenantRoles as $tenantId => $roleNames) {
                    $contextId = $tenantId === '_global' ? null : $tenantId;
                    setPermissionsTeamId($contextId);
                    $user->syncRoles($roleNames);
                }

                foreach ($tenantPermissions as $tenantId => $permissionNames) {
                    $contextId = $tenantId === '_global' ? null : $tenantId;
                    setPermissionsTeamId($contextId);
                    $user->syncPermissions($permissionNames);
                }
            } else {
                // Non-tenancy mode
                if (! empty($roles)) {
                    $user->syncRoles($roles);
                }

                if (! empty($permissions)) {
                    $user->syncPermissions($permissions);
                }
            }
        }
    }

    protected static function seedUserTenantPivot(string $pivot): void
    {
        if (blank($pivotData = json_decode($pivot, true))) {
            return;
        }

        $pivotTable = '';
        if (blank($pivotTable)) {
            return;
        }

        foreach ($pivotData as $row) {
            $uniqueKeys = [];

            if (isset($row['user_id'])) {
                $uniqueKeys['user_id'] = $row['user_id'];
            }

            $tenantForeignKey = 'team_id';
            if (! blank($tenantForeignKey) && isset($row[$tenantForeignKey])) {
                $uniqueKeys[$tenantForeignKey] = $row[$tenantForeignKey];
            }

            if (! empty($uniqueKeys)) {
                DB::table($pivotTable)->updateOrInsert($uniqueKeys, $row);
            }
        }
    }

    protected static function makeRolesWithPermissions(string $rolesWithPermissions): void
    {
        if (blank($rolePlusPermissions = json_decode($rolesWithPermissions, true))) {
            return;
        }

        /** @var Model $roleModel */
        $roleModel = Utils::getRoleModel();
        /** @var Model $permissionModel */
        $permissionModel = Utils::getPermissionModel();

        $tenancyEnabled = false;
        $teamForeignKey = 'team_id';

        foreach ($rolePlusPermissions as $rolePlusPermission) {
            $tenantId = $rolePlusPermission[$teamForeignKey] ?? null;

            // Set tenant context for role creation and permission sync
            if ($tenancyEnabled) {
                setPermissionsTeamId($tenantId);
            }

            $roleData = [
                'name' => $rolePlusPermission['name'],
                'guard_name' => $rolePlusPermission['guard_name'],
            ];

            // Include tenant ID in role data (can be null for global roles)
            if ($tenancyEnabled && ! blank($teamForeignKey)) {
                $roleData[$teamForeignKey] = $tenantId;
            }

            $role = $roleModel::firstOrCreate($roleData);

            if (! blank($rolePlusPermission['permissions'])) {
                $permissionModels = collect($rolePlusPermission['permissions'])
                    ->map(fn ($permission) => $permissionModel::firstOrCreate([
                        'name' => $permission,
                        'guard_name' => $rolePlusPermission['guard_name'],
                    ]))
                    ->all();

                $role->syncPermissions($permissionModels);
            }
        }
    }

    public static function makeDirectPermissions(string $directPermissions): void
    {
        if (blank($permissions = json_decode($directPermissions, true))) {
            return;
        }

        /** @var Model $permissionModel */
        $permissionModel = Utils::getPermissionModel();

        foreach ($permissions as $permission) {
            if ($permissionModel::whereName($permission['name'])->doesntExist()) {
                $permissionModel::create([
                    'name' => $permission['name'],
                    'guard_name' => $permission['guard_name'],
                ]);
            }
        }
    }
}
