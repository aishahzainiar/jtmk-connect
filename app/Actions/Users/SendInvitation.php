<?php

namespace App\Actions\Users;

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\InvitationNotification;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * The email is sent straight away, inside the transaction. If the mail server refuses it,
 * nothing is saved and the administrator sees the error instead of a false success.
 */
class SendInvitation
{
    public function handle(User $inviter, string $email, Role $role, ?int $staffId): Invitation
    {
        return DB::transaction(function () use ($inviter, $email, $role, $staffId): Invitation {
            // An expired invitation for the same person is replaced.
            Invitation::query()->waiting()
                ->where(fn ($q) => $q->where('email', $email)->when($staffId, fn ($q) => $q->orWhere('staff_id', $staffId)))
                ->update(['revoked_at' => now()]);

            $token = Str::random(64);
            $invitation = Invitation::query()->create([
                'email' => $email,
                'role' => $role,
                'staff_id' => $staffId,
                'invited_by' => $inviter->id,
                ...$this->credentials($token),
            ]);

            Audit::record(AuditEvent::InvitationSent, $invitation, new: ['role' => $role->value, 'staff' => $invitation->staff?->full_name]);
            $this->send($invitation, $token);

            return $invitation;
        });
    }

    /** The previous link stops working. */
    public function again(Invitation $invitation): void
    {
        DB::transaction(function () use ($invitation): void {
            $token = Str::random(64);
            $invitation->update($this->credentials($token));

            Audit::record(AuditEvent::InvitationResent, $invitation);
            $this->send($invitation, $token);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function credentials(string $token): array
    {
        return ['token_hash' => Invitation::hash($token), 'expires_at' => now()->addHours(Invitation::VALID_HOURS)];
    }

    private function send(Invitation $invitation, string $token): void
    {
        Notification::route('mail', $invitation->email)
            ->notify((new InvitationNotification($invitation, $token))->locale(config('app.locale')));
    }
}
