<?php

use App\Enums\RecordStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Staff;
use App\Support\Settings;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->travelTo('2026-11-30 10:00');
    [$this->sick, $this->course] = [Staff::factory()->create(['full_name' => 'STAF SAKIT']), Staff::factory()->create(['full_name' => 'STAF KURSUS'])];
    Staff::factory()->count(2)->create();

    // Wednesday to Friday, and one day on Wednesday.
    attendance($this->sick, 'CS', ['start_date' => '2026-11-18', 'end_date' => '2026-11-20']);
    attendance($this->course, 'KL');
});

/**
 * @return array<string, mixed>
 */
function monthly(TestResponse $response): array
{
    return $response->assertOk()->inertiaProps('monthly');
}

it('counts staff days by date, weekday, category and unit', function () {
    $figures = monthly($this->actingAs(userWithRole(Role::Admin))->get(route('attendance.index', ['date' => WORKING_DAY])));

    expect(collect($figures['daily'])->firstWhere('date', WORKING_DAY))->toMatchArray(['present' => 2, 'leave' => 1, 'movement' => 1])
        ->and($figures['categories'])->toBe([['name' => 'Cuti Sakit', 'days' => 3, 'people' => 1], ['name' => 'Kursus / Latihan', 'days' => 1, 'people' => 1]])
        ->and(collect($figures['units'])->sum('leave'))->toBe(3)
        ->and(collect($figures['units'])->sum('movement'))->toBe(1)
        ->and(collect($figures['trend'])->last())->toMatchArray(['month' => '2026-11', 'leave' => 3, 'movement' => 1]);

    // One of the four Wednesdays. JSON has no difference between 0.3 and other notations.
    expect(collect($figures['weekdays'])->firstWhere('weekday', 3)['leave'])->toEqual(0.3);
});

it('shows the summary of each staff member to administrators, on the reports page only', function () {
    $this->actingAs(userWithRole(Role::Admin));
    $staff = $this->get(route('reports.index', ['month' => '2026-11']))->assertOk()->inertiaProps('staff');

    expect(array_column($staff, 'name'))->toBe(['STAF SAKIT', 'STAF KURSUS'])
        ->and($staff[0])->toMatchArray(['leave' => 3, 'movement' => 0, 'reasons' => [['name' => 'Cuti Sakit', 'days' => 3]]])
        ->and(monthly($this->get(route('attendance.index'))))->not->toHaveKey('staff')
        ->and($this->get(route('reports.index', ['month' => '2027-01']))->inertiaProps('staff'))->toBe([]);

    $this->actingAs(userWithRole(Role::Staff))->get(route('reports.index'))->assertForbidden();
});

it('gives staff the graphs without types of leave and without names', function () {
    $response = $this->actingAs(userWithRole(Role::Staff))->get(route('attendance.index', ['date' => '2026-11-30']));
    $figures = monthly($response);

    expect($figures['categories'][0])->toBe(['name' => 'Cuti', 'days' => 3, 'people' => 1])
        ->and(json_encode($figures))->not->toContain('Cuti Sakit')->not->toContain('STAF');
});

it('leaves medical leave out of every graph when the setting says so', function () {
    app(Settings::class)->set('medical_leave_visibility', Settings::MEDICAL_HIDDEN);
    $figures = monthly($this->actingAs(userWithRole(Role::Staff))->get(route('attendance.index', ['date' => WORKING_DAY])));

    expect(collect($figures['daily'])->sum('leave'))->toBe(0)
        ->and(collect($figures['trend'])->sum('leave'))->toBe(0)
        ->and(collect($figures['units'])->sum('leave'))->toBe(0)
        ->and(collect($figures['categories'])->pluck('name')->all())->toBe(['Kursus / Latihan']);
});

it('does not count records that wait for verification', function () {
    attendance(Staff::factory()->create(), 'KL', ['status' => RecordStatus::Pending]);

    expect(collect(monthly($this->actingAs(userWithRole(Role::SuperAdmin))->get(route('attendance.index', ['date' => WORKING_DAY])))['daily'])->sum('movement'))->toBe(1);
});

it('starts the comparison at the first record, for six months at most', function () {
    $this->actingAs(userWithRole(Role::Admin));
    $months = fn (): array => array_column(monthly($this->get(route('attendance.index', ['date' => WORKING_DAY])))['trend'], 'month');
    expect($months())->toBe(['2026-11']);

    attendance($this->course, 'KL', ['start_date' => '2026-10-07', 'end_date' => '2026-10-07']);
    expect($months())->toBe(['2026-10', '2026-11']);

    attendance($this->course, 'KL', ['start_date' => '2026-01-07', 'end_date' => '2026-01-07']);
    expect($months())->toBe(['2026-06', '2026-07', '2026-08', '2026-09', '2026-10', '2026-11']);
});

it('has nothing to show for a month that did not start yet', function () {
    $figures = monthly($this->actingAs(userWithRole(Role::Admin))->get(route('attendance.index', ['date' => '2027-01-05'])));

    expect($figures)->toBe(['daily' => [], 'trend' => [], 'weekdays' => [], 'categories' => [], 'units' => []]);
});

it('gives administrators the figures and the verified records of a month for the PDF', function () {
    attendance($this->course, 'KL', ['start_date' => '2026-10-07', 'end_date' => '2026-10-07']);
    // From the month before into this one.
    attendance($this->course, 'KL', ['start_date' => '2026-10-30', 'end_date' => '2026-11-02', 'private_remarks' => 'RAHSIA']);
    attendance($this->sick, 'KL', ['start_date' => '2026-11-25', 'end_date' => '2026-11-25', 'status' => RecordStatus::Pending]);

    $response = $this->actingAs(userWithRole(Role::Admin))->getJson(route('attendance.report', ['month' => '2026-11']))->assertOk()
        ->assertJsonPath('month', '2026-11')
        ->assertJsonPath('staff.0.name', 'STAF SAKIT')
        ->assertJsonCount(3, 'records')
        ->assertJsonPath('records.0.start_date', '2026-10-30');

    expect($response->getContent())->not->toContain('RAHSIA')
        ->and(AuditLog::query()->where('event', 'attendance_exported')->count())->toBe(1);

    $this->getJson(route('attendance.report', ['month' => '2027-01']))->assertNotFound();
    $this->getJson(route('attendance.report', ['month' => 'x']))->assertUnprocessable();
});

it('does not let staff download the report', function () {
    $this->actingAs(userWithRole(Role::Staff))->getJson(route('attendance.report', ['month' => '2026-11']))->assertForbidden();
    expect($this->get(route('attendance.index'))->inertiaProps('canExport'))->toBeFalse();
});
