<?php

namespace App\Http\Controllers;

use App\Enums\CategoryKind;
use App\Enums\DayStatus;
use App\Enums\RecordStatus;
use App\Http\Requests\AttendanceFilterRequest;
use App\Models\AttendanceRecord;
use App\Models\CalendarEvent;
use App\Models\Document;
use App\Models\Notice;
use App\Models\User;
use App\Services\Attendance\AttendanceViewer;
use App\Services\Attendance\DailyRecords;
use App\Services\Attendance\StaffDay;
use App\Services\Attendance\StaffStatusCalculator;
use App\Services\Attendance\WorkingDays;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly StaffStatusCalculator $calculator,
        private readonly WorkingDays $workingDays,
        private readonly Settings $settings,
        private readonly DailyRecords $dailyRecords,
    ) {}

    public function __invoke(AttendanceFilterRequest $request): Response
    {
        $user = $request->viewer();
        $viewer = new AttendanceViewer($user, $this->settings);
        $date = $request->selectedDate();
        $days = $this->calculator->forDate($date);

        return Inertia::render('dashboard', [
            'filters' => ['date' => $date->toDateString(), 'category' => $request->validated('category')],
            'isWorkingDay' => $this->workingDays->isWorkingDay($date),
            'isFuture' => $date->isFuture(),
            'cards' => $viewer->cards($days),
            'categories' => $viewer->categories(),
            'movements' => $this->dailyRecords->query($viewer, $date, $days, $request->validated('category'))
                ->whereHas('category', fn ($query) => $query->where('kind', '!=', CategoryKind::Present))
                ->where('status', RecordStatus::Confirmed)
                ->get()
                ->map(fn (AttendanceRecord $record): array => $viewer->record($record))
                ->values(),
            'daily' => $this->dailyTrend($viewer, $date),
            'notices' => $this->notices($user),
            'events' => $this->events($user),
            'documents' => $this->documents($user),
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

    /**
     * @return list<array<string, mixed>>
     */
    private function notices(User $user): array
    {
        return array_values(Notice::query()->live()->visibleTo($user)->orderByDesc('is_pinned')->latest('publish_at')->limit(4)->get()
            ->map(fn (Notice $notice): array => [
                'title' => $notice->title,
                'priority' => $notice->priority,
                'is_pinned' => $notice->is_pinned,
                'expires_at' => $notice->expires_at?->toDateString(),
            ])->all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function events(User $user): array
    {
        return array_values(CalendarEvent::query()->visibleTo($user)->where('end_at', '>=', now())->orderBy('start_at')->limit(4)->get()
            ->map(fn (CalendarEvent $event): array => [
                'title' => $event->title,
                'date' => $event->start_at->toDateString(),
                'time' => $event->is_all_day ? null : $event->start_at->format('H:i'),
                'location' => $event->location,
            ])->all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function documents(User $user): array
    {
        return array_values(Document::query()->visibleTo($user)->latest()->latest('id')->limit(4)->get()
            ->map(fn (Document $document): array => [
                'title' => $document->title,
                'extension' => pathinfo($document->original_name, PATHINFO_EXTENSION),
                'visibility' => $document->visibility->value,
            ])->all());
    }
}
