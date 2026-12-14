<?php

namespace App\Actions\Users;

use App\Enums\AuditEvent;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;

/** The row stays for the audit log, but its email address and staff record become free for a new account. */
class DeleteUser
{
    use ProtectsLastSuperAdmin;

    public function handle(User $target): void
    {
        DB::transaction(function () use ($target): void {
            $this->lockRoles();
            $target = User::query()->findOrFail($target->id);
            $this->ensureNotLastSuperAdmin($target, 'user');

            Audit::record(AuditEvent::UserDeleted, $target, old: [
                'email' => $target->email,
                'role' => $target->getRoleNames()->first(),
                'staff' => $target->staff?->full_name,
            ]);

            $target->endSessions();
            $target->forceFill(['email' => "deleted-{$target->id}@deleted.invalid", 'staff_id' => null, 'is_active' => false])->save();
            $target->delete();
        });
    }
}
