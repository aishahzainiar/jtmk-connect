<?php

namespace App\Policies;

use App\Enums\Visibility;
use App\Models\Contact;
use App\Models\User;

class ContactPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('info.view');
    }

    public function view(User $user, Contact $contact): bool
    {
        return $user->can('info.view') && $this->reaches($user, $contact);
    }

    public function create(User $user): bool
    {
        return $user->can('info.manage');
    }

    public function update(User $user, Contact $contact): bool
    {
        return $user->can('info.manage') && $this->reaches($user, $contact);
    }

    public function delete(User $user, Contact $contact): bool
    {
        return $user->can('info.manage') && $this->reaches($user, $contact);
    }

    /** An item above the user's visibility level cannot be opened or managed, whatever their permissions. */
    private function reaches(User $user, Contact $contact): bool
    {
        return in_array($contact->visibility, Visibility::allowedFor($user), true);
    }
}
