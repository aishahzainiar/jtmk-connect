<?php

namespace App\Services\Attendance;

use App\Enums\CategoryKind;
use App\Enums\RecordStatus;
use App\Models\AttendanceRecord;
use Illuminate\Validation\ValidationException;

/** The overlap rules of the planning report, section 11. Call it while the staff row is locked. */
class RecordClashes
{
    /** R1: the same person, category, dates and times, verified or waiting. */
    public function refuseDuplicate(AttendanceRecord $record): void
    {
        $exists = AttendanceRecord::query()
            ->when($record->exists, fn ($query) => $query->whereKeyNot($record->id))
            ->where('status', '!=', RecordStatus::Cancelled)
            ->where('staff_id', $record->staff_id)
            ->where('category_id', $record->category_id)
            ->where('start_date', $record->start_date->toDateString())
            ->where('end_date', $record->end_date->toDateString())
            ->where('start_time', $record->start_time)
            ->where('end_time', $record->end_time)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['start_date' => __('ui.attendance.duplicate')]);
        }
    }

    /** R2, R3 and R6: two verified records that cannot both be true. */
    public function refuseClash(AttendanceRecord $record): void
    {
        $clash = AttendanceRecord::query()->with('category')
            ->when($record->exists, fn ($query) => $query->whereKeyNot($record->id))
            ->where('status', RecordStatus::Confirmed)
            ->where('staff_id', $record->staff_id)
            ->overlapping($record->start_date, $record->end_date)
            ->get()
            ->first(fn (AttendanceRecord $other): bool => $this->clashes($record, $other));

        if ($clash !== null) {
            throw ValidationException::withMessages(['start_date' => __('ui.attendance.clash', ['record' => $clash->label()])]);
        }
    }

    private function clashes(AttendanceRecord $one, AttendanceRecord $other): bool
    {
        $kinds = [$one->category->kind, $other->category->kind];

        if (in_array(CategoryKind::Movement, $kinds, true)) {
            // R5: leave replaces a movement, so both may stay.
            if (in_array(CategoryKind::Leave, $kinds, true)) {
                return false;
            }

            // R7: somebody in the office can still go to a meeting.
            if (in_array(CategoryKind::Present, $kinds, true)) {
                return $one->category->kind === CategoryKind::Movement ? $one->isWholeDay() : $other->isWholeDay();
            }
        }

        // R4: times that only touch do not overlap. Without times, a record covers the whole day.
        return $one->isWholeDay() || $other->isWholeDay()
            || ($one->start_time < $other->end_time && $other->start_time < $one->end_time);
    }
}
