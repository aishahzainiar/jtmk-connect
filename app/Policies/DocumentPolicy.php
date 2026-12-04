<?php

namespace App\Policies;

use App\Enums\Visibility;
use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('documents.view');
    }

    public function view(User $user, Document $document): bool
    {
        return $user->can('documents.view') && $this->reaches($user, $document);
    }

    public function create(User $user): bool
    {
        return $user->can('documents.upload');
    }

    public function update(User $user, Document $document): bool
    {
        return $user->can('documents.update') && $this->reaches($user, $document);
    }

    public function delete(User $user, Document $document): bool
    {
        return $user->can('documents.archive') && $this->reaches($user, $document);
    }

    public function download(User $user, Document $document): bool
    {
        return $user->can('documents.download') && $this->reaches($user, $document);
    }

    /** An item above the user's visibility level cannot be opened or managed, whatever their permissions. */
    private function reaches(User $user, Document $document): bool
    {
        return in_array($document->visibility, Visibility::allowedFor($user), true);
    }
}
