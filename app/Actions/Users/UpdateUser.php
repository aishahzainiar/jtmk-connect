<?php

namespace App\Actions\Users;

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UpdateUser
{
    public function __construct(private ChangeUserRole $changeRole) {}

    /**
     * @param  Role|null  $role  Null keeps the role.
     */
    public function handle(User $target, string $name, string $email, ?int $staffId, ?Role $role): void
    {
        DB::transaction(function () use ($target, $name, $email, $staffId, $role): void {
            // First, because it locks the roles. See ProtectsLastSuperAdmin.
            if ($role !== null) {
                $this->changeRole->handle($target, $role);
            }

            $before = $this->snapshot($target);
            $target->forceFill(['name' => $name, 'email' => $email, 'staff_id' => $staffId])->save();
            $after = $this->snapshot($target->load('staff'));

            $changed = array_keys(array_filter($after, fn (?string $value, string $field): bool => $value !== $before[$field], ARRAY_FILTER_USE_BOTH));

            if ($changed !== []) {
                Audit::record(AuditEvent::UserUpdated, $target, Arr::only($before, $changed), Arr::only($after, $changed));
            }
        });
    }

    /**
     * @return array<string, string|null>
     */
    private function snapshot(User $user): array
    {
        return ['name' => $user->name, 'email' => $user->email, 'staff' => $user->staff?->full_name];
    }
}
