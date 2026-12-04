<?php

namespace App\Policies;

use App\Enums\Visibility;
use App\Models\Notice;
use App\Models\User;

class NoticePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('notices.view');
    }

    public function view(User $user, Notice $notice): bool
    {
        return $user->can('notices.view') && $this->reaches($user, $notice) && ($notice->isLive() || $user->can('notices.manage'));
    }

    public function create(User $user): bool
    {
        return $user->can('notices.manage');
    }

    public function update(User $user, Notice $notice): bool
    {
        return $user->can('notices.manage') && $this->reaches($user, $notice);
    }

    public function delete(User $user, Notice $notice): bool
    {
        return $user->can('notices.manage') && $this->reaches($user, $notice);
    }

    /** An item above the user's visibility level cannot be opened or managed, whatever their permissions. */
    private function reaches(User $user, Notice $notice): bool
    {
        return in_array($notice->visibility, Visibility::allowedFor($user), true);
    }
}
