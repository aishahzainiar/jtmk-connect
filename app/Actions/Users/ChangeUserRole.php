<?php

namespace App\Actions\Users;

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;

class ChangeUserRole
{
    use ProtectsLastSuperAdmin;

    public function handle(User $target, Role $role): void
    {
        DB::transaction(function () use ($target, $role): void {
            $this->lockRoles();
            $target = User::query()->findOrFail($target->id);
            $old = $target->getRoleNames()->first();

            if ($old === $role->value) {
                return;
            }

            $this->ensureNotLastSuperAdmin($target, 'role');
            $target->syncRoles([$role]);
            Audit::record(AuditEvent::RoleChanged, $target, ['role' => $old], ['role' => $role->value]);
        });
    }
}
