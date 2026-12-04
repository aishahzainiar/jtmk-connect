<?php

namespace App\Services\Attendance;

use App\Enums\CategoryKind;
use App\Enums\DayStatus;
use App\Enums\RecordStatus;
use App\Models\AttendanceRecord;
use App\Models\Staff;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Works out exactly one status per person per date (planning report, section 11).
 *
 * The first match wins: confirmed leave, confirmed whole-day movement, confirmed
 * timed movement, explicit presence, pending record, otherwise present.
 */
class StaffStatusCalculator
{
    /**
     * @param  list<CarbonImmutable>  $dates  in ascending order
     * @return array<string, array<int, StaffDay>> date => staff id => status
     */
    public function forDates(array $dates): array
    {
        if ($dates === []) {
            return [];
        }

        $staffIds = Staff::query()->active()->pluck('id')->all();
        $records = AttendanceRecord::query()
            ->with('category')
            ->whereIn('staff_id', $staffIds)
            ->where('status', '!=', RecordStatus::Cancelled)
            ->overlapping($dates[0], $dates[count($dates) - 1])
            ->get()
            ->groupBy('staff_id');

        $result = [];
        foreach ($dates as $date) {
            foreach ($staffIds as $id) {
                $today = ($records->get($id) ?? collect())
                    ->filter(fn (AttendanceRecord $record): bool => $record->covers($date));

                $result[$date->toDateString()][$id] = $this->resolve($today->toBase());
            }
        }

        return $result;
    }

    /**
     * @return array<int, StaffDay> staff id => status
     */
    public function forDate(CarbonImmutable $date): array
    {
        return $this->forDates([$date])[$date->toDateString()] ?? [];
    }

    /**
     * @param  Collection<int, AttendanceRecord>  $records  one person's records covering one date
     */
    private function resolve(Collection $records): StaffDay
    {
        $winner = $records
            ->filter(fn (AttendanceRecord $record): bool => $record->status === RecordStatus::Confirmed)
            ->sortBy(fn (AttendanceRecord $record): array => [
                match ($record->category->kind) {
                    CategoryKind::Leave => 0,
                    CategoryKind::Movement => $record->isWholeDay() ? 1 : 2,
                    CategoryKind::Present => 3,
                },
                $record->category->count_priority,
                $record->id,
            ])
            ->first();

        if ($winner !== null) {
            return new StaffDay(DayStatus::from($winner->category->kind->value), $winner->category);
        }

        return new StaffDay($records->isEmpty() ? DayStatus::Present : DayStatus::Pending);
    }
}
