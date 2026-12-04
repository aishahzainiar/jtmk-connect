<?php

namespace App\Services\Attendance;

use App\Enums\CategoryKind;
use App\Enums\RecordStatus;
use App\Models\AttendanceRecord;
use App\Models\Staff;
use Carbon\CarbonImmutable;

class CalendarEntries
{
    /**
     * Confirmed leave and movements in a period, as the viewer may see them.
     *
     * @return list<array<string, mixed>>
     */
    public function between(AttendanceViewer $viewer, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $records = $viewer->restrict(AttendanceRecord::query())
            ->with(['staff', 'category'])
            ->where('status', RecordStatus::Confirmed)
            ->whereHas('category', fn ($q) => $q->where('kind', '!=', CategoryKind::Present))
            ->whereIn('staff_id', Staff::query()->active()->select('id'))
            ->overlapping($from, $to)
            ->orderBy('start_date')->orderBy('staff_id')
            ->get();

        return array_values($records->map(fn (AttendanceRecord $record): array => $viewer->record($record))->all());
    }
}
