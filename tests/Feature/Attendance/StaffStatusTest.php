<?php

use App\Enums\DayStatus;
use App\Enums\RecordStatus;
use App\Models\CalendarEvent;
use App\Models\Staff;
use App\Services\Attendance\StaffStatusCalculator;
use App\Services\Attendance\WorkingDays;
use Carbon\CarbonImmutable;

function statusOf(Staff $staff, string $date = WORKING_DAY): DayStatus
{
    return app(StaffStatusCalculator::class)->forDate(CarbonImmutable::parse($date))[$staff->id]->status;
}

it('counts staff without records as present', function () {
    expect(statusOf(Staff::factory()->create()))->toBe(DayStatus::Present);
});

it('never counts a person with only a pending record as present', function () {
    $staff = Staff::factory()->create();
    attendance($staff, 'CR', ['status' => RecordStatus::Pending]);

    expect(statusOf($staff))->toBe(DayStatus::Pending);
});

it('ignores cancelled records', function () {
    $staff = Staff::factory()->create();
    attendance($staff, 'CR', ['status' => RecordStatus::Cancelled]);

    expect(statusOf($staff))->toBe(DayStatus::Present);
});

it('gives each person one status when records overlap', function () {
    $staff = Staff::factory()->create();
    attendance($staff, 'MS', ['start_time' => '09:00', 'end_time' => '10:00']);
    attendance($staff, 'KL');

    $days = app(StaffStatusCalculator::class)->forDate(CarbonImmutable::parse(WORKING_DAY));
    expect($days)->toHaveCount(1)->and($days[$staff->id]->category->code)->toBe('KL');

    attendance($staff, 'CR');
    expect(statusOf($staff))->toBe(DayStatus::Leave);
});

it('covers every date of a multi-day record and no others', function () {
    $staff = Staff::factory()->create();
    attendance($staff, 'CR', ['start_date' => '2026-11-17', 'end_date' => '2026-11-19']);

    expect(statusOf($staff, '2026-11-16'))->toBe(DayStatus::Present)
        ->and(statusOf($staff, '2026-11-17'))->toBe(DayStatus::Leave)
        ->and(statusOf($staff, '2026-11-19'))->toBe(DayStatus::Leave)
        ->and(statusOf($staff, '2026-11-20'))->toBe(DayStatus::Present);
});

it('leaves out staff who no longer work in the department', function () {
    $staff = Staff::factory()->create(['employment_status' => 'retired']);

    expect(app(StaffStatusCalculator::class)->forDate(CarbonImmutable::parse(WORKING_DAY)))->not->toHaveKey($staff->id);
});

it('does not count weekends and public holidays as working days', function () {
    CalendarEvent::query()->create([
        'title' => 'Cuti Umum', 'type' => CalendarEvent::PUBLIC_HOLIDAY, 'is_all_day' => true,
        'start_at' => '2026-11-18 00:00:00', 'end_at' => '2026-11-18 23:59:59',
    ]);

    $days = app(WorkingDays::class)->between(CarbonImmutable::parse('2026-11-16'), CarbonImmutable::parse('2026-11-22'));

    expect(array_map(fn (CarbonImmutable $day): string => $day->toDateString(), $days))
        ->toBe(['2026-11-16', '2026-11-17', '2026-11-19', '2026-11-20']);
});
