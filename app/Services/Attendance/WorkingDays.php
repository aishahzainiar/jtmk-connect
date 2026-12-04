<?php

namespace App\Services\Attendance;

use App\Models\CalendarEvent;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class WorkingDays
{
    public function __construct(private readonly Settings $settings) {}

    /**
     * Working dates in the period, without weekends and public holidays.
     *
     * @return list<CarbonImmutable>
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $weekdays = (array) $this->settings->get('working_days');
        $holidays = $this->holidays($from, $to);
        $dates = [];

        for ($date = $from->startOfDay(); $date->lte($to); $date = $date->addDay()) {
            $isHoliday = $holidays->contains(
                fn (CalendarEvent $event): bool => $date->betweenIncluded($event->start_at->startOfDay(), $event->end_at),
            );

            if (in_array($date->dayOfWeekIso, $weekdays, true) && ! $isHoliday) {
                $dates[] = $date;
            }
        }

        return $dates;
    }

    public function isWorkingDay(CarbonImmutable $date): bool
    {
        return $this->between($date, $date) !== [];
    }

    /**
     * @return Collection<int, CalendarEvent>
     */
    private function holidays(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return CalendarEvent::query()->where('type', CalendarEvent::PUBLIC_HOLIDAY)->between($from, $to)->get()->toBase();
    }
}
