<?php

namespace App\Policies;

use App\Enums\EmploymentStatus;
use App\Models\ActionPlan;
use App\Models\User;

class ActionPlanPolicy
{
    /** Everyone has the page. Without viewEvery it lists only the programs they are in charge of. */
    public function viewAny(User $user): bool
    {
        return $user->can('action-plans.view');
    }

    public function viewEvery(User $user): bool
    {
        return $user->can('action-plans.manage') || $user->can('reports.view');
    }

    public function view(User $user, ActionPlan $plan): bool
    {
        return $this->viewEvery($user) || $this->isInCharge($user, $plan);
    }

    public function create(User $user): bool
    {
        return $user->can('action-plans.manage');
    }

    /** Also verifies documents, sends them back and notes printed copies. */
    public function update(User $user, ActionPlan $plan): bool
    {
        return $user->can('action-plans.manage');
    }

    public function delete(User $user, ActionPlan $plan): bool
    {
        return $user->can('action-plans.manage');
    }

    /** Sends documents and says how the program went. */
    public function respond(User $user, ActionPlan $plan): bool
    {
        return $user->can('action-plans.manage') || $this->isInCharge($user, $plan);
    }

    /** The full report of a year. */
    public function export(User $user): bool
    {
        return $user->can('action-plans.manage');
    }

    private function isInCharge(User $user, ActionPlan $plan): bool
    {
        return $user->can('action-plans.view')
            && $user->staff_id !== null
            && $user->staff?->employment_status === EmploymentStatus::Active
            && $plan->staff->contains('id', $user->staff_id);
    }
}
