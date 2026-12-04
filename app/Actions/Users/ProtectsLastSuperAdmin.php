<?php

namespace App\Actions\Users;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

trait ProtectsLastSuperAdmin
{
    /**
     * Makes role and status changes wait for each other. Must be the first query of the
     * transaction, so everything read afterwards includes the change that went before.
     */
    private function lockRoles(): void
    {
        DB::table(config('permission.table_names.roles'))->where('name', Role::SuperAdmin->value)->lockForUpdate()->get();
    }

    private function ensureNotLastSuperAdmin(User $target, string $field): void
    {
        $others = User::role(Role::SuperAdmin)->where('is_active', true)->whereKeyNot($target->id)->exists();

        if ($target->is_active && $target->isSuperAdmin() && ! $others) {
            throw ValidationException::withMessages([$field => __('ui.users.last_super_admin')]);
        }
    }
}
