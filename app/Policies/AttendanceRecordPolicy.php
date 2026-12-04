<?php

namespace App\Policies;

use App\Enums\RecordStatus;
use App\Models\AttendanceRecord;
use App\Models\User;

class AttendanceRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('attendance.view');
    }

    /** Normal staff see confirmed records only. AttendanceViewer also hides the type of leave. */
    public function view(User $user, AttendanceRecord $record): bool
    {
        return $user->can('attendance.view') && ($record->status === RecordStatus::Confirmed || $user->can('attendance.view-sensitive'));
    }

    public function create(User $user): bool
    {
        return $user->can('attendance.create');
    }

    public function update(User $user, AttendanceRecord $record): bool
    {
        return $user->can('attendance.update') && $record->status !== RecordStatus::Cancelled;
    }

    public function verify(User $user, AttendanceRecord $record): bool
    {
        return $user->can('attendance.verify') && $record->status === RecordStatus::Pending;
    }

    /** Cancel. The record is kept. */
    public function delete(User $user, AttendanceRecord $record): bool
    {
        return $user->can('attendance.cancel') && $record->status !== RecordStatus::Cancelled;
    }
}
