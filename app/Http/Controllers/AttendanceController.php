<?php

namespace App\Http\Controllers;

use App\Enums\CategoryKind;
use App\Enums\EmploymentStatus;
use App\Http\Requests\AttendanceFilterRequest;
use App\Models\AttendanceCategory;
use App\Models\AttendanceRecord;
use App\Models\Staff;
use App\Models\User;
use App\Services\Attendance\AttendanceViewer;
use App\Services\Attendance\DailyRecords;
use App\Services\Attendance\MonthlyFigures;
use App\Services\Attendance\StaffStatusCalculator;
use App\Support\Settings;
use App\Support\Sql;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    /** How many waiting records are listed at once. */
    private const int WAITING = 50;

    public function __construct(
        private readonly StaffStatusCalculator $calculator,
        private readonly MonthlyFigures $figures,
    ) {}

    public function __invoke(AttendanceFilterRequest $request, DailyRecords $records, Settings $settings): Response
    {
        $user = $request->viewer();
        $viewer = new AttendanceViewer($user, $settings);
        $date = $request->selectedDate();
        $search = $request->validated('search');
        // A Super Admin: adds for anybody, verifies, changes and deletes.
        $isManager = $user->can('attendance.verify');

        $query = $records->query($viewer, $date, $this->calculator->forDate($date), $request->validated('category'))
            ->when($search, fn ($q) => $q->whereHas('staff', fn ($staff) => $staff->where(fn ($inner) => $inner
                ->where('full_name', 'like', Sql::contains($search))
                ->orWhere('staff_no', 'like', Sql::contains($search)))));

        return Inertia::render('attendance/index', [
            'filters' => ['date' => $date->toDateString(), 'category' => $request->validated('category'), 'search' => $search],
            'categories' => $viewer->categories(),
            'isManager' => $isManager,
            'options' => $this->options($user, $isManager),
            'waiting' => $this->waiting($viewer, $user, $isManager),
            'records' => $query->paginate(25)->withQueryString()->through(fn (AttendanceRecord $record): array => $viewer->record($record)),
            'monthly' => $this->figures->for($viewer, $date),
            'canExport' => $user->can('reports.export'),
        ]);
    }

    /**
     * What the form offers, or null for an account that cannot add a record.
     *
     * @return array{categories: list<array<string, mixed>>, staff: list<array{id: int, name: string}>|null}|null
     */
    private function options(User $user, bool $isManager): ?array
    {
        if (! $user->can('create', AttendanceRecord::class) || (! $isManager && $user->staff?->employment_status !== EmploymentStatus::Active)) {
            return null;
        }

        return [
            'categories' => array_values(AttendanceCategory::query()->where('is_active', true)->orderBy('sort_order')->get()
                ->map(fn (AttendanceCategory $category): array => ['code' => $category->code, 'name' => $category->name, 'has_times' => $category->kind === CategoryKind::Movement])->all()),
            'staff' => $isManager ? array_values(Staff::query()->active()->orderBy('full_name')->get()
                ->map(fn (Staff $staff): array => ['id' => $staff->id, 'name' => $staff->full_name])->all()) : null,
        ];
    }

    /**
     * Records that are not verified yet. A Super Admin sees all of them, and other people only their own.
     *
     * @return array{total: int, records: list<array<string, mixed>>}
     */
    private function waiting(AttendanceViewer $viewer, User $user, bool $isManager): array
    {
        $query = AttendanceRecord::query()->waiting()->unless($isManager, fn ($q) => $q->where('staff_id', $user->staff_id));

        return [
            'total' => $query->count(),
            'records' => array_values($query->with(['staff', 'category'])->orderBy('start_date')->orderBy('id')->limit(self::WAITING)->get()
                ->map(fn (AttendanceRecord $record): array => $viewer->record($record, isOwn: $record->staff_id === $user->staff_id))->all()),
        ];
    }
}
