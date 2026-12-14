<?php

namespace App\Actions\Users;

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\Invitation;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;

/** Adds an account without sending an email. The administrator passes on the first password. */
class CreateUser
{
    public function handle(string $name, string $email, string $password, Role $role, ?int $staffId): User
    {
        return DB::transaction(function () use ($name, $email, $password, $role, $staffId): User {
            $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
            $user->forceFill(['staff_id' => $staffId, 'is_active' => true, 'email_verified_at' => now()])->save();
            $user->assignRole($role);

            // An invitation for the same person is no longer needed.
            Invitation::query()->waiting()
                ->where(fn ($q) => $q->where('email', $email)->when($staffId, fn ($q) => $q->orWhere('staff_id', $staffId)))
                ->update(['revoked_at' => now()]);

            Audit::record(AuditEvent::UserCreated, $user, new: ['role' => $role->value, 'staff' => $user->staff?->full_name]);

            return $user;
        });
    }
}
