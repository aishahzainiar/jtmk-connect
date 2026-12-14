<?php

use App\Enums\RecordStatus;
use App\Enums\Role;
use App\Models\Staff;
use App\Support\Settings;
use Illuminate\Support\Arr;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->sick = Staff::factory()->create(['full_name' => 'STAF SAKIT']);
    $this->resting = Staff::factory()->create(['full_name' => 'STAF REHAT']);
    $this->waiting = Staff::factory()->create(['full_name' => 'STAF MENUNGGU']);
    Staff::factory()->count(3)->create();

    attendance($this->sick, 'CS', ['details' => 'Butiran klinik', 'private_remarks' => 'Catatan sulit']);
    attendance($this->resting, 'CR', ['details' => 'Urusan keluarga']);
    attendance($this->waiting, 'KL', ['status' => RecordStatus::Pending]);
});

dataset('attendance pages', [
    'dashboard' => fn (): string => route('dashboard', ['date' => WORKING_DAY]),
    'attendance' => fn (): string => route('attendance.index', ['date' => WORKING_DAY]),
    'calendar' => fn (): string => route('calendar.index', ['month' => substr(WORKING_DAY, 0, 7)]),
]);

it('never sends leave types, leave details, remarks or pending names to staff', function (string $url) {
    // With a staff record, so that the form is offered too.
    $user = userWithRole(Role::Staff);
    $user->forceFill(['staff_id' => Staff::factory()->create()->id])->save();

    $this->actingAs($user)->get($url)->assertOk()
        ->assertDontSee(['Butiran klinik', 'Urusan keluarga', 'Catatan sulit', 'STAF MENUNGGU'])
        ->assertInertia(function (Assert $page) {
            // Only the form names the types of leave, as choices for one's own record.
            $props = json_encode(Arr::except($page->toArray()['props'], 'options'), JSON_THROW_ON_ERROR);

            expect($props)->not->toContain('Cuti Sakit')->not->toContain('Cuti Rehat')->not->toContain('Cuti Kecemasan');
        });
})->with('attendance pages');

it('never sends private remarks, even to administrators', function (string $url) {
    $this->actingAs(userWithRole(Role::SuperAdmin))->get($url)->assertOk()
        ->assertSee('Cuti Sakit')
        ->assertDontSee('Catatan sulit');
})->with('attendance pages');

it('shows staff who is away, without the reason', function () {
    $this->actingAs(userWithRole(Role::Staff))->get(route('attendance.index', ['date' => WORKING_DAY]))->assertSee('STAF SAKIT');
});

it('does not let staff find medical leave through a filter', function () {
    $this->actingAs(userWithRole(Role::Staff))
        ->get(route('attendance.index', ['date' => WORKING_DAY, 'category' => 'CS']))
        ->assertInertia(fn (Assert $page) => $page->has('records.data', 0));

    $this->get(route('attendance.index', ['date' => WORKING_DAY, 'category' => 'CUTI']))
        ->assertInertia(fn (Assert $page) => $page->has('records.data', 2));
});

it('leaves medical leave out completely when the setting says so', function (string $url) {
    app(Settings::class)->set('medical_leave_visibility', Settings::MEDICAL_HIDDEN);

    $this->actingAs(userWithRole(Role::Staff))->get($url)->assertOk()->assertDontSee('STAF SAKIT');
})->with('attendance pages');

it('shows cards that add up to the total', function (Role $role, string $visibility) {
    app(Settings::class)->set('medical_leave_visibility', $visibility);

    $this->actingAs(userWithRole($role))->get(route('dashboard', ['date' => WORKING_DAY]))
        ->assertInertia(function (Assert $page) {
            $cards = collect($page->toArray()['props']['cards']);

            expect($cards->where('key', '!=', 'total')->sum('count'))->toBe($cards->firstWhere('key', 'total')['count']);
        });
})->with([Role::Staff, Role::Admin])->with([Settings::MEDICAL_GENERIC, Settings::MEDICAL_HIDDEN]);

it('hides account details in the staff directory from staff', function () {
    $this->actingAs(userWithRole(Role::Staff))->get(route('staff.index'))
        ->assertInertia(fn (Assert $page) => $page->where('isManager', false)
            ->missing('staff.data.0.account')->missing('staff.data.0.employment_status'));
});

it('refuses impossible filter values', function (array $query) {
    $this->actingAs(userWithRole(Role::Staff))
        ->from(route('dashboard'))->get(route('attendance.index', $query))
        ->assertRedirect(route('dashboard'))->assertSessionHasErrors(array_keys($query));
})->with([
    'date' => [['date' => '2026-02-31']],
    'far date' => [['date' => '9999-12-31']],
    'search' => [['search' => str_repeat('a', 101)]],
]);

it('treats search wildcards as ordinary text', function () {
    $this->actingAs(userWithRole(Role::Staff))->get(route('staff.index', ['search' => '%']))
        ->assertInertia(fn (Assert $page) => $page->where('staff.total', 0));
});
