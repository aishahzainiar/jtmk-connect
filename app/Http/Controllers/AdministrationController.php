<?php

namespace App\Http\Controllers;

use App\Enums\CategoryKind;
use App\Enums\DayStatus;
use App\Http\Requests\AttendanceFilterRequest;
use App\Models\Announcement;
use App\Models\AnnouncementFile;
use App\Models\AnnouncementTemplate;
use App\Models\AttendanceCategory;
use App\Models\Staff;
use App\Services\Attendance\AttendanceViewer;
use App\Services\Attendance\MonthlyFigures;
use App\Services\Attendance\StaffStatusCalculator;
use App\Services\Attendance\WorkingDays;
use App\Support\DocumentFiles;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Number;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Administrative views. Announcements are changed by AnnouncementController.
 */
class AdministrationController extends Controller
{
    public function announcements(): Response
    {
        return Inertia::render('announcements/index', [
            'announcements' => Announcement::query()->with(['author', 'files', 'staff'])->latest('announcement_date')->latest('id')->paginate(15)
                ->through(fn (Announcement $item): array => [
                    'id' => $item->id, 'title' => $item->title, 'type' => $item->type, 'date' => $item->announcement_date->toDateString(),
                    'body' => $item->body, 'author' => $item->author?->name, 'action_for' => $item->action_for,
                    'staff' => $item->staff->map(fn (Staff $person): array => ['id' => $person->id, 'name' => $person->full_name]),
                    'files' => $item->files->map(fn (AnnouncementFile $file): array => [
                        'id' => $file->id, 'name' => $file->original_name, 'size' => Number::fileSize($file->size_bytes), 'url' => route('announcements.file', $file),
                    ]),
                ]),
            'templates' => AnnouncementTemplate::query()->orderBy('id')->get(['name', 'heading', 'body', 'is_default']),
            'options' => [
                'types' => Announcement::TYPES,
                'today' => CarbonImmutable::today()->toDateString(),
                'action_for' => Announcement::ACTION_FOR,
                'staff' => Staff::query()->active()->orderBy('full_name')->get(['id', 'full_name'])
                    ->map(fn (Staff $person): array => ['id' => $person->id, 'name' => $person->full_name]),
                'extensions' => DocumentFiles::EXTENSIONS,
                'max_files' => Announcement::MAX_FILES,
                'max_kilobytes' => DocumentFiles::MAX_KILOBYTES,
            ],
        ]);
    }

    public function reports(AttendanceFilterRequest $request, StaffStatusCalculator $calculator, WorkingDays $workingDays, MonthlyFigures $figures, Settings $settings): Response
    {
        $today = CarbonImmutable::today();
        $month = $request->selectedMonth();
        $months = [];
        $perCategory = [];

        // The selected month and the five before it. Days still to come are not counted.
        for ($i = 5; $i >= 0; $i--) {
            $start = $month->subMonths($i);
            $end = $start->endOfMonth()->min($today);
            $dates = $end->lt($start) ? [] : $workingDays->between($start, $end);
            $totals = ['present' => 0, 'leave' => 0, 'movement' => 0, 'pending' => 0];
            $perCategory = [];

            foreach ($calculator->forDates($dates) as $statuses) {
                foreach ($statuses as $day) {
                    $totals[$day->status->value]++;
                    if ($day->category !== null && $day->status !== DayStatus::Present) {
                        $perCategory[$day->category->id] = ($perCategory[$day->category->id] ?? 0) + 1;
                    }
                }
            }

            $months[] = ['month' => $start->format('Y-m'), 'working_days' => count($dates), ...$totals];
        }

        return Inertia::render('reports/index', [
            'month' => $month->format('Y-m'),
            'summary' => $months[5],
            'categories' => AttendanceCategory::query()->where('kind', '!=', CategoryKind::Present)->orderBy('sort_order')->get()
                ->map(fn (AttendanceCategory $category): array => [
                    'name' => $category->name, 'colour' => $category->colour, 'days' => $perCategory[$category->id] ?? 0,
                ]),
            'trend' => $months,
            'staff' => $figures->byStaff(new AttendanceViewer($request->viewer(), $settings), $month),
        ]);
    }
}
