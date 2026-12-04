<?php

namespace App\Actions\Users;

use App\Enums\AuditEvent;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;

class ChangeUserStatus
{
    use ProtectsLastSuperAdmin;

    public function handle(User $target, bool $active): void
    {
        DB::transaction(function () use ($target, $active): void {
            $this->lockRoles();
            $target = User::query()->findOrFail($target->id);

            if ($target->is_active === $active) {
                return;
            }

            if (! $active) {
                $this->ensureNotLastSuperAdmin($target, 'is_active');
            }

            $target->forceFill(['is_active' => $active])->save();

            if (! $active) {
                $target->endSessions();
            }

            Audit::record($active ? AuditEvent::UserActivated : AuditEvent::UserDeactivated, $target);
        });
    }
}
