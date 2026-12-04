<?php

namespace App\Policies;

use App\Enums\EmploymentStatus;
use App\Models\Staff;
use App\Models\User;

class StaffPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('staff.view');
    }

    /** People who left or transferred are visible to administrators only. */
    public function view(User $user, Staff $staff): bool
    {
        return $user->can('staff.view') && ($staff->employment_status === EmploymentStatus::Active || $user->can('staff.update'));
    }

    public function create(User $user): bool
    {
        return $user->can('staff.create');
    }

    public function update(User $user, Staff $staff): bool
    {
        return $user->can('staff.update');
    }

    /** Archive. Staff records are never removed for good. */
    public function delete(User $user, Staff $staff): bool
    {
        return $user->can('staff.archive');
    }

    public function restore(User $user, Staff $staff): bool
    {
        return $user->can('staff.archive');
    }

    public function export(User $user): bool
    {
        return $user->can('staff.export');
    }
}
