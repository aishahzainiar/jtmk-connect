<?php

use App\Enums\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Everyone may add an attendance record, and only a Super Admin changes, deletes or verifies it.
 * RolePermissionSeeder leaves existing roles alone, so they are changed here. A new database has no roles yet.
 */
return new class extends Migration
{
    private const array OWNERS_ONLY = ['attendance.update', 'attendance.cancel', 'attendance.verify'];

    public function up(): void
    {
        $this->revoke(Role::Admin, self::OWNERS_ONLY);
        $this->grant(Role::Staff, ['attendance.create']);
    }

    public function down(): void
    {
        $this->grant(Role::Admin, self::OWNERS_ONLY);
        $this->revoke(Role::Staff, ['attendance.create']);
    }

    /** @param  list<string>  $permissions */
    private function grant(Role $role, array $permissions): void
    {
        foreach (DB::table('roles')->where('name', $role->value)->pluck('id') as $roleId) {
            foreach (DB::table('permissions')->whereIn('name', $permissions)->pluck('id') as $permissionId) {
                DB::table('role_has_permissions')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permissionId]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** @param  list<string>  $permissions */
    private function revoke(Role $role, array $permissions): void
    {
        DB::table('role_has_permissions')
            ->whereIn('role_id', DB::table('roles')->where('name', $role->value)->pluck('id'))
            ->whereIn('permission_id', DB::table('permissions')->whereIn('name', $permissions)->pluck('id'))
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
