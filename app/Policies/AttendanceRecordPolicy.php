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

    /** Before it is verified, only the person and Super Admins see a record. AttendanceViewer also hides the type of leave. */
    public function view(User $user, AttendanceRecord $record): bool
    {
        return $user->can('attendance.view') && ($record->status === RecordStatus::Confirmed || $user->can('attendance.verify') || ($user->staff_id !== null && $record->staff_id === $user->staff_id));
    }

    /** Everyone adds their own record, and a Super Admin one for anybody. */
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

    /** The row is kept, and only marked as deleted. */
    public function delete(User $user, AttendanceRecord $record): bool
    {
        return $user->can('attendance.cancel') && $record->status !== RecordStatus::Cancelled;
    }
}
