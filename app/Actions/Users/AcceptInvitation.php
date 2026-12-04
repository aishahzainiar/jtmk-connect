<?php

namespace App\Actions\Users;

use App\Enums\AuditEvent;
use App\Models\Invitation;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcceptInvitation
{
    public function handle(Invitation $invitation, string $name, string $password): User
    {
        return DB::transaction(function () use ($invitation, $name, $password): User {
            $invitation = Invitation::query()->open()->whereKey($invitation->id)->lockForUpdate()->first();

            if ($invitation === null || $this->isTaken($invitation)) {
                throw ValidationException::withMessages(['email' => __('account.invitation_invalid')]);
            }

            $user = new User(['name' => $name, 'email' => $invitation->email, 'password' => $password]);
            $user->forceFill([
                'staff_id' => $invitation->staff_id,
                'is_active' => true,
                // Opening the link proves that the address belongs to this person.
                'email_verified_at' => now(),
            ])->save();
            $user->assignRole($invitation->role);

            $invitation->forceFill(['accepted_at' => now()])->save();
            Audit::record(AuditEvent::InvitationAccepted, $user, new: ['role' => $invitation->role->value], by: $user);

            return $user;
        });
    }

    /** Someone may have received this email address or staff record since the invitation was sent. */
    private function isTaken(Invitation $invitation): bool
    {
        return User::query()->where('email', $invitation->email)
            ->when($invitation->staff_id, fn ($q, $id) => $q->orWhere('staff_id', $id))
            ->exists();
    }
}
