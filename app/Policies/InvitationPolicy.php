<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Invitation;
use App\Models\User;

class InvitationPolicy
{
    /** Anyone who may invite can invite Staff. Other roles need a Super Admin. */
    public function create(User $user, ?Role $role = null): bool
    {
        return $user->can('users.invite') && (($role ?? Role::Staff) === Role::Staff || $user->canManageAdmins());
    }

    /** Send again. */
    public function update(User $user, Invitation $invitation): bool
    {
        return $invitation->isWaiting() && $this->create($user, $invitation->role);
    }

    /** Cancel. The row is kept. */
    public function delete(User $user, Invitation $invitation): bool
    {
        return $this->update($user, $invitation);
    }
}
