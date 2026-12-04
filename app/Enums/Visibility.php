<?php

namespace App\Enums;

use App\Models\User;

enum Visibility: string
{
    case AllStaff = 'all_staff';
    case AdminOnly = 'admin_only';
    case SuperAdminOnly = 'super_admin_only';

    /**
     * The levels a user may see.
     *
     * @return list<self>
     */
    public static function allowedFor(User $user): array
    {
        return match (true) {
            $user->hasRole(Role::SuperAdmin) => self::cases(),
            $user->hasRole(Role::Admin) => [self::AllStaff, self::AdminOnly],
            default => [self::AllStaff],
        };
    }
}
