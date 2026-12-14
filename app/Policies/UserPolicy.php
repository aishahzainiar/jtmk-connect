<?php

namespace App\Policies;

use App\Models\User;

/**
 * Accounts of Super Admins and Admins can only be managed by a Super Admin.
 * The last active Super Admin is protected separately, inside a locked transaction.
 */
class UserPolicy
{
    public function view(User $user, User $target): bool
    {
        return $user->can('users.view');
    }

    /** Name, email and staff record. */
    public function update(User $user, User $target): bool
    {
        return $this->manages($user, $target);
    }

    public function delete(User $user, User $target): bool
    {
        return $this->manages($user, $target) && ! $user->is($target);
    }

    public function changeRole(User $user, User $target): bool
    {
        return $user->canManageAdmins() && ! $user->is($target);
    }

    public function changeStatus(User $user, User $target): bool
    {
        return $this->manages($user, $target) && ! $user->is($target);
    }

    public function linkStaff(User $user, User $target): bool
    {
        return $this->manages($user, $target);
    }

    public function sendPasswordReset(User $user, User $target): bool
    {
        return $this->manages($user, $target) && $target->is_active;
    }

    /** For someone who lost both their phone and their recovery codes. */
    public function resetTwoFactor(User $user, User $target): bool
    {
        return $user->canManageAdmins() && ! $user->is($target) && $target->hasEnabledTwoFactorAuthentication();
    }

    private function manages(User $user, User $target): bool
    {
        return $user->can('users.deactivate') && ($user->canManageAdmins() || ! $target->isAdministrator());
    }
}
