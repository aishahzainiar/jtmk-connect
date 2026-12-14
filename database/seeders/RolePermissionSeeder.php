<?php

namespace Database\Seeders;

use App\Enums\Role as RoleName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Safe to run in production: it adds missing roles and permissions and only
 * assigns defaults to roles it has just created.
 */
class RolePermissionSeeder extends Seeder
{
    /** Granted to every role. */
    private const array EVERYONE = [
        'dashboard.view', 'staff.view', 'attendance.view', 'attendance.create', 'info.view',
        'documents.view', 'documents.download', 'notices.view', 'calendar.view', 'action-plans.view',
    ];

    /** Granted to Admin and Super Admin. */
    private const array ADMIN = [
        'staff.create', 'staff.update', 'staff.archive', 'staff.export',
        'attendance.view-sensitive',
        'imports.view', 'imports.create', 'imports.confirm',
        'announcements.view', 'announcements.create', 'announcements.update', 'announcements.share',
        'templates.manage', 'info.manage',
        'documents.upload', 'documents.update', 'documents.archive',
        'notices.manage', 'calendar.manage', 'reports.view', 'reports.export',
    ];

    /** Granted to Super Admin only. */
    private const array SUPER_ADMIN = [
        'users.view', 'users.invite', 'users.deactivate', 'users.manage-admins',
        'settings.manage', 'audit.view',
        'attendance.update', 'attendance.cancel', 'attendance.verify', 'action-plans.manage',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ([...self::EVERYONE, ...self::ADMIN, ...self::SUPER_ADMIN] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $defaults = [
            RoleName::Staff->value => self::EVERYONE,
            RoleName::Admin->value => [...self::EVERYONE, ...self::ADMIN],
            RoleName::SuperAdmin->value => [...self::EVERYONE, ...self::ADMIN, ...self::SUPER_ADMIN],
        ];

        foreach ($defaults as $name => $permissions) {
            $role = Role::query()->firstOrCreate(['name' => $name, 'guard_name' => 'web']);

            if ($role->wasRecentlyCreated) {
                $role->givePermissionTo($permissions);
            }
        }
    }
}
