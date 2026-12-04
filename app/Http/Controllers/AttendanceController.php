<?php

namespace App\Http\Controllers;

use App\Enums\RecordStatus;
use App\Http\Requests\AttendanceFilterRequest;
use App\Models\AttendanceRecord;
use App\Services\Attendance\AttendanceViewer;
use App\Services\Attendance\DailyRecords;
use App\Services\Attendance\StaffStatusCalculator;
use App\Support\Settings;
use App\Support\Sql;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function __invoke(AttendanceFilterRequest $request, StaffStatusCalculator $calculator, DailyRecords $records, Settings $settings): Response
    {
        $viewer = new AttendanceViewer($request->viewer(), $settings);
        $date = $request->selectedDate();
        $search = $request->validated('search');
        $status = $viewer->seesEverything() ? $request->validated('status') : null;

        $query = $records->query($viewer, $date, $calculator->forDate($date), $request->validated('category'))
            ->when($search, fn ($q) => $q->whereHas('staff', fn ($staff) => $staff->where(fn ($inner) => $inner
                ->where('full_name', 'like', Sql::contains($search))
                ->orWhere('staff_no', 'like', Sql::contains($search)))))
            ->when($status, fn ($q) => $q->where('status', $status));

        return Inertia::render('attendance/index', [
            'filters' => ['date' => $date->toDateString(), 'category' => $request->validated('category'), 'search' => $search, 'status' => $status],
            'categories' => $viewer->categories(),
            'statuses' => $viewer->seesEverything() ? array_column(RecordStatus::cases(), 'value') : [],
            'records' => $query->paginate(25)->withQueryString()->through(fn (AttendanceRecord $record): array => $viewer->record($record)),
        ]);
    }
}
