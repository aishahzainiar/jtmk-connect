<?php

namespace App\Policies;

use App\Enums\Visibility;
use App\Models\CalendarEvent;
use App\Models\User;

class CalendarEventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('calendar.view');
    }

    public function view(User $user, CalendarEvent $event): bool
    {
        return $user->can('calendar.view') && $this->reaches($user, $event);
    }

    public function create(User $user): bool
    {
        return $user->can('calendar.manage');
    }

    public function update(User $user, CalendarEvent $event): bool
    {
        return $user->can('calendar.manage') && $this->reaches($user, $event);
    }

    public function delete(User $user, CalendarEvent $event): bool
    {
        return $user->can('calendar.manage') && $this->reaches($user, $event);
    }

    /** An item above the user's visibility level cannot be opened or managed, whatever their permissions. */
    private function reaches(User $user, CalendarEvent $event): bool
    {
        return in_array($event->visibility, Visibility::allowedFor($user), true);
    }
}
