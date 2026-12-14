<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceFilterRequest;
use App\Models\CalendarEvent;
use App\Models\Document;
use App\Models\Notice;
use App\Models\User;
use App\Services\Attendance\AttendanceViewer;
use App\Services\Attendance\StaffStatusCalculator;
use App\Services\Attendance\WorkingDays;
use App\Services\Birthdays;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /** How many events and birthdays are listed. */
    private const int EVENTS = 6;

    public function __construct(
        private readonly StaffStatusCalculator $calculator,
        private readonly WorkingDays $workingDays,
        private readonly Settings $settings,
        private readonly Birthdays $birthdays,
    ) {}

    public function __invoke(AttendanceFilterRequest $request): Response
    {
        $user = $request->viewer();
        $viewer = new AttendanceViewer($user, $this->settings);
        $date = $request->selectedDate();
        $days = $this->calculator->forDate($date);

        return Inertia::render('dashboard', [
            'filters' => ['date' => $date->toDateString()],
            'isWorkingDay' => $this->workingDays->isWorkingDay($date),
            'isFuture' => $date->isFuture(),
            'cards' => $viewer->cards($days),
            'notices' => $this->notices($user),
            'events' => $this->events($user),
            'documents' => $this->documents($user),
        ]);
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
     * What comes next on the calendar, together with the birthdays of staff.
     *
     * @return list<array<string, mixed>>
     */
    private function events(User $user): array
    {
        $today = CarbonImmutable::today();
        $events = array_values(CalendarEvent::query()->visibleTo($user)->where('end_at', '>=', now())->orderBy('start_at')->limit(self::EVENTS)->get()
            ->map(fn (CalendarEvent $event): array => [
                'title' => $event->title,
                'date' => $event->start_at->toDateString(),
                'time' => $event->is_all_day ? null : $event->start_at->format('H:i'),
                'location' => $event->location,
                'is_birthday' => false,
            ])->all());

        foreach ($this->birthdays->between($today, $today->addYear()->subDay()) as $birthday) {
            $events[] = ['title' => __('ui.calendar.birthday_of', ['name' => $birthday['name']]), 'date' => $birthday['date'], 'time' => null, 'location' => null, 'is_birthday' => true];
        }

        usort($events, fn (array $a, array $b): int => $a['date'] <=> $b['date']);

        return array_slice($events, 0, self::EVENTS);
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
