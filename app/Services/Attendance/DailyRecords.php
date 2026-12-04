<?php

namespace App\Services\Attendance;

use App\Enums\CategoryKind;
use App\Enums\DayStatus;
use App\Enums\RecordStatus;
use App\Models\AttendanceRecord;
use App\Models\Staff;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class DailyRecords
{
    /**
     * Records covering a date that the viewer may see, ordered by name.
     * A confirmed leave replaces that person's confirmed movements on the same date.
     *
     * @param  array<int, StaffDay>  $days
     * @return Builder<AttendanceRecord>
     */
    public function query(AttendanceViewer $viewer, CarbonImmutable $date, array $days, ?string $category): Builder
    {
        $onLeave = array_keys(array_filter($days, fn (StaffDay $day): bool => $day->status === DayStatus::Leave));

        $query = AttendanceRecord::query()
            ->with(['staff', 'category'])
            ->overlapping($date, $date)
            ->whereIn('staff_id', Staff::query()->active()->select('id'))
            ->whereNot(fn (Builder $q) => $q
                ->whereIn('staff_id', $onLeave)
                ->where('status', RecordStatus::Confirmed)
                ->whereHas('category', fn (Builder $c) => $c->where('kind', '!=', CategoryKind::Leave)));

        // Ordering by category would reveal which leave type lies behind a merged "Cuti".
        return $viewer->filterCategory($viewer->restrict($query), $category)
            ->orderBy(Staff::query()->select('full_name')->whereColumn('staff.id', 'attendance_records.staff_id'))
            ->orderBy('start_time')
            ->orderBy('attendance_records.id');
    }
}
