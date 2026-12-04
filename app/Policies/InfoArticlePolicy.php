<?php

namespace App\Policies;

use App\Enums\PublicationStatus;
use App\Enums\Visibility;
use App\Models\InfoArticle;
use App\Models\User;

class InfoArticlePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('info.view');
    }

    public function view(User $user, InfoArticle $article): bool
    {
        return $user->can('info.view') && $this->reaches($user, $article) && ($article->status === PublicationStatus::Published || $user->can('info.manage'));
    }

    public function create(User $user): bool
    {
        return $user->can('info.manage');
    }

    public function update(User $user, InfoArticle $article): bool
    {
        return $user->can('info.manage') && $this->reaches($user, $article);
    }

    public function delete(User $user, InfoArticle $article): bool
    {
        return $user->can('info.manage') && $this->reaches($user, $article);
    }

    /** An item above the user's visibility level cannot be opened or managed, whatever their permissions. */
    private function reaches(User $user, InfoArticle $article): bool
    {
        return in_array($article->visibility, Visibility::allowedFor($user), true);
    }
}
