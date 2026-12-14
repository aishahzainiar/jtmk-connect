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
        return $user->can('notices.view') && $this->reaches($user, $notice) && ($notice->isLive() || $this->manages($user, $notice));
    }

    /** Everyone may write a notice. It stays off the board until it is published. */
    public function create(User $user): bool
    {
        return $user->can('notices.view');
    }

    public function update(User $user, Notice $notice): bool
    {
        return $this->manages($user, $notice) && $this->reaches($user, $notice);
    }

    public function delete(User $user, Notice $notice): bool
    {
        return $this->manages($user, $notice) && $this->reaches($user, $notice);
    }

    public function publish(User $user, Notice $notice): bool
    {
        return $user->can('notices.manage') && $this->reaches($user, $notice);
    }

    /** Administrators manage every notice, and other people only their own. */
    private function manages(User $user, Notice $notice): bool
    {
        return $user->can('notices.manage') || ($user->can('notices.view') && $notice->author_id === $user->id);
    }

    /** An item above the user's visibility level cannot be opened or managed, whatever their permissions. */
    private function reaches(User $user, Notice $notice): bool
    {
        return in_array($notice->visibility, Visibility::allowedFor($user), true);
    }
}
