<?php

namespace App\Services\Attendance;

use App\Enums\DayStatus;
use App\Models\AttendanceRecord;
use App\Models\Staff;
use Carbon\CarbonImmutable;

/**
 * The numbers behind the monthly graphs.
 *
 * Everything is counted in staff days (one person on one working day), up to today, and only
 * from what the viewer may see. Days that still wait for verification are in none of the counts.
 *
 * @phpstan-type Count array{present: int, leave: int, movement: int}
 */
class MonthlyFigures
{
    private const array NOTHING = ['present' => 0, 'leave' => 0, 'movement' => 0];

    public function __construct(
        private readonly StaffStatusCalculator $calculator,
        private readonly WorkingDays $workingDays,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function for(AttendanceViewer $viewer, CarbonImmutable $date): array
    {
        $month = $date->startOfMonth();
        $days = $this->days($viewer, $month);
        $trend = [];

        foreach ($days as $day => $statuses) {
            $key = substr($day, 0, 7);
            $trend[$key] = $this->add($trend[$key] ?? self::NOTHING, $this->count($statuses));
        }

        $days = array_filter($days, fn (string $day): bool => str_starts_with($day, $month->format('Y-m')), ARRAY_FILTER_USE_KEY);
        $daily = array_map($this->count(...), $days);

        return [
            'daily' => array_map(fn (string $day, array $count): array => ['date' => $day, ...$count], array_keys($daily), $daily),
            'trend' => array_map(fn (string $key, array $count): array => ['month' => $key, ...$count], array_keys($trend), $trend),
            'weekdays' => $this->weekdays($daily),
            'categories' => $this->categories($viewer, $days),
            'units' => $this->units($days),
        ];
    }

    /**
     * Everybody who was away in a month, with the most days first.
     * Names next to totals are only for people who manage attendance.
     *
     * @return list<array<string, mixed>>
     */
    public function byStaff(AttendanceViewer $viewer, CarbonImmutable $month): array
    {
        $end = $month->endOfMonth()->min(CarbonImmutable::today());

        return $viewer->seesEverything() && $end->gte($month) ? $this->staff($this->calculator->forDates($this->workingDays->between($month, $end))) : [];
    }

    /**
     * The month and up to five before it, but nothing before the first record. Without that limit,
     * the months before the system was used would look as if everybody was always present.
     *
     * @return array<string, array<int, StaffDay>>
     */
    private function days(AttendanceViewer $viewer, CarbonImmutable $month): array
    {
        $end = $month->endOfMonth()->min(CarbonImmutable::today());

        if ($end->lt($month)) {
            return [];
        }

        $first = $viewer->restrict(AttendanceRecord::query())->min('start_date');
        $first = is_string($first) ? CarbonImmutable::parse($first)->startOfMonth() : $month;
        $start = $month->subMonths(5)->max($first)->min($month);

        return array_map($viewer->visibleDays(...), $this->calculator->forDates($this->workingDays->between($start, $end)));
    }

    /**
     * @param  array<int, StaffDay>  $statuses
     * @return Count
     */
    private function count(array $statuses): array
    {
        $count = self::NOTHING;

        foreach ($statuses as $day) {
            $count = $this->add($count, $this->one($day));
        }

        return $count;
    }

    /**
     * @return Count
     */
    private function one(StaffDay $day): array
    {
        return [
            'present' => (int) ($day->status === DayStatus::Present),
            'leave' => (int) ($day->status === DayStatus::Leave),
            'movement' => (int) ($day->status === DayStatus::Movement),
        ];
    }

    /**
     * @param  Count  $a
     * @param  Count  $b
     * @return Count
     */
    private function add(array $a, array $b): array
    {
        return ['present' => $a['present'] + $b['present'], 'leave' => $a['leave'] + $b['leave'], 'movement' => $a['movement'] + $b['movement']];
    }

    /**
     * The average for each day of the week, because a month does not have the same number of each.
     *
     * @param  array<string, Count>  $daily
     * @return list<array<string, int|float>>
     */
    private function weekdays(array $daily): array
    {
        $groups = [];

        foreach ($daily as $day => $count) {
            $groups[CarbonImmutable::parse($day)->dayOfWeekIso][] = $count;
        }

        ksort($groups);
        $rows = [];

        foreach ($groups as $weekday => $counts) {
            $rows[] = ['weekday' => $weekday, ...array_map(
                fn (int $total): float => round($total / count($counts), 1),
                array_reduce($counts, $this->add(...), self::NOTHING),
            )];
        }

        return $rows;
    }

    /**
     * Every reason that was used, with the most staff days first. Types of leave are one reason for most people.
     *
     * @param  array<string, array<int, StaffDay>>  $days
     * @return list<array{name: string, days: int, people: int}>
     */
    private function categories(AttendanceViewer $viewer, array $days): array
    {
        $rows = [];

        foreach ($days as $statuses) {
            foreach ($statuses as $id => $day) {
                if ($day->category !== null && $day->status !== DayStatus::Present) {
                    ['code' => $code, 'name' => $name] = $viewer->category($day->category);
                    $rows[$code]['name'] = $name;
                    $rows[$code]['days'] = ($rows[$code]['days'] ?? 0) + 1;
                    $rows[$code]['people'][$id] = true;
                }
            }
        }

        usort($rows, fn (array $a, array $b): int => [$b['days'], $a['name']] <=> [$a['days'], $b['name']]);

        return array_map(fn (array $row): array => ['name' => $row['name'], 'days' => $row['days'], 'people' => count($row['people'])], $rows);
    }

    /**
     * @param  array<string, array<int, StaffDay>>  $days
     * @return list<array<string, int|string>>
     */
    private function units(array $days): array
    {
        $unitOf = Staff::query()->active()->with('unit')->get()->mapWithKeys(fn (Staff $staff): array => [$staff->id => $staff->unit->name])->all();
        $rows = [];

        foreach ($this->perPerson($days) as $id => $count) {
            $rows[$unitOf[$id]] = $this->add($rows[$unitOf[$id]] ?? self::NOTHING, $count);
        }

        ksort($rows);

        return array_map(fn (string $name, array $count): array => ['name' => $name, ...$count], array_keys($rows), $rows);
    }

    /**
     * @param  array<string, array<int, StaffDay>>  $days
     * @return list<array<string, mixed>>
     */
    private function staff(array $days): array
    {
        $reasons = [];

        foreach ($days as $statuses) {
            foreach ($statuses as $id => $day) {
                if ($day->category !== null && $day->status !== DayStatus::Present) {
                    $reasons[$id][$day->category->name] = ($reasons[$id][$day->category->name] ?? 0) + 1;
                }
            }
        }

        $people = $this->perPerson($days);
        $rows = Staff::query()->whereKey(array_keys($reasons))->get()->map(fn (Staff $staff): array => [
            'id' => $staff->id,
            'name' => $staff->full_name,
            'leave' => $people[$staff->id]['leave'],
            'movement' => $people[$staff->id]['movement'],
            'reasons' => array_map(fn (string $name, int $total): array => ['name' => $name, 'days' => $total], array_keys($reasons[$staff->id]), $reasons[$staff->id]),
        ])->all();

        usort($rows, fn (array $a, array $b): int => [$b['leave'] + $b['movement'], $a['name']] <=> [$a['leave'] + $a['movement'], $b['name']]);

        return $rows;
    }

    /**
     * @param  array<string, array<int, StaffDay>>  $days
     * @return array<int, Count> staff id => count
     */
    private function perPerson(array $days): array
    {
        $people = [];

        foreach ($days as $statuses) {
            foreach ($statuses as $id => $day) {
                $people[$id] = $this->add($people[$id] ?? self::NOTHING, $this->one($day));
            }
        }

        return $people;
    }
}
