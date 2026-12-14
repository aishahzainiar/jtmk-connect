<?php

namespace App\Policies;

use App\Enums\Visibility;
use App\Models\DocumentLink;
use App\Models\User;

class DocumentLinkPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('info.view');
    }

    public function create(User $user): bool
    {
        return $user->can('info.manage');
    }

    public function update(User $user, DocumentLink $link): bool
    {
        return $user->can('info.manage') && $this->reaches($user, $link);
    }

    public function delete(User $user, DocumentLink $link): bool
    {
        return $user->can('info.manage') && $this->reaches($user, $link);
    }

    /** A link above the user's visibility level cannot be managed, whatever their permissions. */
    private function reaches(User $user, DocumentLink $link): bool
    {
        return in_array($link->visibility, Visibility::allowedFor($user), true);
    }
}
