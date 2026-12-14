<?php

namespace App\Http\Controllers;

use App\Enums\DayStatus;
use App\Enums\RecordStatus;
use App\Http\Requests\AttendanceFilterRequest;
use App\Models\AttendanceRecord;
use App\Services\Attendance\AttendanceViewer;
use App\Services\Attendance\DailyRecords;
use App\Services\Attendance\StaffDay;
use App\Services\Attendance\StaffStatusCalculator;
use App\Services\Attendance\WorkingDays;
use App\Support\Settings;
use App\Support\Sql;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function __construct(
        private readonly StaffStatusCalculator $calculator,
        private readonly WorkingDays $workingDays,
    ) {}

    public function __invoke(AttendanceFilterRequest $request, DailyRecords $records, Settings $settings): Response
    {
        $viewer = new AttendanceViewer($request->viewer(), $settings);
        $date = $request->selectedDate();
        $search = $request->validated('search');
        $status = $viewer->seesEverything() ? $request->validated('status') : null;

        $query = $records->query($viewer, $date, $this->calculator->forDate($date), $request->validated('category'))
            ->when($search, fn ($q) => $q->whereHas('staff', fn ($staff) => $staff->where(fn ($inner) => $inner
                ->where('full_name', 'like', Sql::contains($search))
                ->orWhere('staff_no', 'like', Sql::contains($search)))))
            ->when($status, fn ($q) => $q->where('status', $status));

        return Inertia::render('attendance/index', [
            'filters' => ['date' => $date->toDateString(), 'category' => $request->validated('category'), 'search' => $search, 'status' => $status],
            'categories' => $viewer->categories(),
            'statuses' => $viewer->seesEverything() ? array_column(RecordStatus::cases(), 'value') : [],
            'records' => $query->paginate(25)->withQueryString()->through(fn (AttendanceRecord $record): array => $viewer->record($record)),
            'daily' => $this->dailyTrend($viewer, $date),
        ]);
    }

    /**
     * Counts for each working day of the month, up to today.
     *
     * @return list<array<string, int|string>>
     */
    private function dailyTrend(AttendanceViewer $viewer, CarbonImmutable $date): array
    {
        $start = $date->startOfMonth();
        $end = $date->endOfMonth()->min(CarbonImmutable::today());

        if ($end->lt($start)) {
            return [];
        }

        $rows = [];
        foreach ($this->calculator->forDates($this->workingDays->between($start, $end)) as $day => $statuses) {
            $statuses = $viewer->visibleDays($statuses);
            $row = ['date' => $day];
            foreach (DayStatus::cases() as $status) {
                $row[$status->value] = count(array_filter($statuses, fn (StaffDay $item): bool => $item->status === $status));
            }
            $rows[] = $row;
        }

        return $rows;
    }
}
