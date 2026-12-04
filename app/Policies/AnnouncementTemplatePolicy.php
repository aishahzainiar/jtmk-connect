<?php

namespace App\Policies;

use App\Models\AnnouncementTemplate;
use App\Models\User;

class AnnouncementTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('announcements.view');
    }

    public function create(User $user): bool
    {
        return $user->can('templates.manage');
    }

    public function update(User $user, AnnouncementTemplate $template): bool
    {
        return $user->can('templates.manage');
    }

    public function delete(User $user, AnnouncementTemplate $template): bool
    {
        return $user->can('templates.manage');
    }
}
