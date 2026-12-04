<?php

namespace App\Http\Controllers;

use App\Enums\CategoryKind;
use App\Enums\DayStatus;
use App\Http\Requests\AttendanceFilterRequest;
use App\Models\Announcement;
use App\Models\AnnouncementTemplate;
use App\Models\AttendanceCategory;
use App\Services\Attendance\StaffStatusCalculator;
use App\Services\Attendance\WorkingDays;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Read-only administrative views. Their actions arrive in Phases 5 and 7.
 */
class AdministrationController extends Controller
{
    public function announcements(): Response
    {
        return Inertia::render('announcements/index', [
            'announcements' => Announcement::query()->with('author')->latest('announcement_date')->latest('id')->paginate(15)
                ->through(fn (Announcement $item): array => [
                    'title' => $item->title, 'type' => $item->type, 'date' => $item->announcement_date->toDateString(),
                    'status' => $item->status->value, 'author' => $item->author?->name,
                ]),
            'templates' => AnnouncementTemplate::query()->orderBy('id')->get(['name', 'heading', 'body', 'is_default']),
        ]);
    }

    public function reports(AttendanceFilterRequest $request, StaffStatusCalculator $calculator, WorkingDays $workingDays): Response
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
        ]);
    }
}
