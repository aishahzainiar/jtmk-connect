<?php

namespace App\Policies;

use App\Enums\EmploymentStatus;
use App\Models\AttendanceReport;
use App\Models\User;
use App\Support\Settings;

class AttendanceReportPolicy
{
    /** Everyone has the page. Without viewEvery it lists only their own reports. */
    public function viewAny(User $user): bool
    {
        return $user->can('attendance.view');
    }

    public function viewEvery(User $user): bool
    {
        return $user->can('reports.view') || $this->isHead($user);
    }

    public function view(User $user, AttendanceReport $report): bool
    {
        return $this->viewEvery($user) || ($user->can('attendance.view') && $user->staff_id !== null && $report->staff_id === $user->staff_id);
    }

    /** Everyone uploads their own report, and a Super Admin one for anybody. */
    public function create(User $user): bool
    {
        return $user->can('attendance.create');
    }

    public function update(User $user, AttendanceReport $report): bool
    {
        return $user->can('attendance.update');
    }

    public function delete(User $user, AttendanceReport $report): bool
    {
        return $user->can('attendance.cancel');
    }

    /** All the files at once, to print them for Unit Khidmat Pengurusan. */
    public function export(User $user): bool
    {
        return $user->can('attendance.update');
    }

    /** Only the head of department. A Super Admin chooses who that is, but cannot sign. */
    public function sign(User $user, AttendanceReport $report): bool
    {
        return $this->isHead($user) && ! $report->isSigned();
    }

    private function isHead(User $user): bool
    {
        return $user->staff_id !== null
            && $user->staff_id === app(Settings::class)->get('head_staff_id')
            && $user->staff?->employment_status === EmploymentStatus::Active;
    }
}
