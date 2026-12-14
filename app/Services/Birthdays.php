<?php

namespace App\Services;

use App\Models\Staff;
use Carbon\CarbonImmutable;

/** Everyone may see whose birthday it is. The year of birth is never part of the answer. */
class Birthdays
{
    /**
     * @return list<array{name: string, date: string}> In order of date.
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $birthdays = [];

        foreach (Staff::query()->active()->whereNotNull('date_of_birth')->orderBy('full_name')->get(['full_name', 'date_of_birth']) as $person) {
            $born = $person->date_of_birth;

            if ($born === null) {
                continue;
            }

            // A period around New Year covers two years.
            for ($year = $from->year; $year <= $to->year; $year++) {
                $month = CarbonImmutable::parse(sprintf('%04d-%02d-01', $year, $born->month));
                // 29 February is celebrated on the 28th in other years.
                $date = $month->setDay(min($born->day, $month->daysInMonth))->toDateString();

                if ($date >= $from->toDateString() && $date <= $to->toDateString()) {
                    $birthdays[] = ['name' => $person->full_name, 'date' => $date];
                }
            }
        }

        usort($birthdays, fn (array $a, array $b): int => $a['date'] <=> $b['date']);

        return $birthdays;
    }
}
