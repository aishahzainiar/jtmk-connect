<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Staff;
use App\Models\Unit;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function newStaff(array $changes = []): array
{
    return [
        'staff_no' => 'PSIS-9001', 'full_name' => 'Orang Baharu', 'designation' => 'Pensyarah DH44', 'position' => '',
        'unit_id' => Unit::query()->firstOrCreate(['code' => 'DTD'], ['name' => 'Program Teknologi Digital'])->id,
        'email' => '', 'phone' => '', 'employment_status' => 'active',
        ...$changes,
    ];
}

it('lets admins and super admins add staff', function (Role $role) {
    $admin = userWithRole($role);

    $this->actingAs($admin)->post(route('staff.store'), newStaff(['email' => 'Baharu@Example.com', 'phone' => '03-0000 1200']))
        ->assertSessionHasNoErrors()->assertRedirect(route('staff.index'));

    $staff = Staff::query()->where('staff_no', 'PSIS-9001')->sole();
    expect($staff->email)->toBe('baharu@example.com')
        ->and($staff->position)->toBeNull()
        ->and($staff->unit->code)->toBe('DTD')
        ->and(AuditLog::query()->where('event', 'staff_created')->sole()->causer_id)->toBe($admin->id);
})->with([Role::Admin, Role::SuperAdmin]);

it('offers the new person when an account is added', function () {
    $this->actingAs(userWithRole(Role::SuperAdmin))->post(route('staff.store'), newStaff());

    $this->get(route('users.index'))->assertInertia(fn (Assert $page) => $page->where('accountForm.staff.0.name', 'Orang Baharu'));
});

it('adds a new unit together with the first person in it', function () {
    $this->actingAs(userWithRole(Role::Admin))
        ->post(route('staff.store'), newStaff(['unit_id' => null, 'unit_name' => 'Unit Baharu', 'unit_code' => 'ub']))
        ->assertSessionHasNoErrors();

    $unit = Unit::query()->where('name', 'Unit Baharu')->sole();
    expect($unit->code)->toBe('UB')
        ->and(Staff::query()->sole()->unit_id)->toBe($unit->id);

    $this->get(route('staff.index'))->assertInertia(fn (Assert $page) => $page->where('units.1.name', 'Unit Baharu'));
});

it('refuses wrong details', function (array $changes, string $field) {
    $this->actingAs(userWithRole(Role::Admin))->post(route('staff.store'), newStaff($changes))->assertSessionHasErrors($field);

    expect(Staff::query()->count())->toBe(0)
        ->and(Unit::query()->count())->toBe(1);
})->with([
    'no name' => [['full_name' => ''], 'full_name'],
    'no staff number' => [['staff_no' => ''], 'staff_no'],
    'no designation' => [['designation' => ''], 'designation'],
    'no unit' => [['unit_id' => ''], 'unit_id'],
    'unknown unit' => [['unit_id' => 999999], 'unit_id'],
    'new unit without a code' => [['unit_id' => '', 'unit_name' => 'Unit Baharu'], 'unit_code'],
    'new unit that exists' => [['unit_id' => '', 'unit_name' => 'Program Teknologi Digital', 'unit_code' => 'XX'], 'unit_name'],
    'old and new unit together' => [['unit_name' => 'Unit Baharu', 'unit_code' => 'UB'], 'unit_name'],
    'bad email' => [['email' => 'bukan-emel'], 'email'],
    'bad phone' => [['phone' => 'telefon'], 'phone'],
    'unknown status' => [['employment_status' => 'boss'], 'employment_status'],
]);

it('refuses a staff number that was used before, even by archived staff', function () {
    Staff::factory()->create(['staff_no' => 'PSIS-9001'])->delete();

    $this->actingAs(userWithRole(Role::Admin))->post(route('staff.store'), newStaff())->assertSessionHasErrors('staff_no');
});

it('is closed to normal staff', function () {
    $this->actingAs(userWithRole(Role::Staff));

    $this->post(route('staff.store'), newStaff())->assertForbidden();
    $this->get(route('staff.index'))->assertInertia(fn (Assert $page) => $page->where('canCreate', false));
    expect(Staff::query()->count())->toBe(0);
});

it('keeps the filters that were open behind the form', function () {
    $this->actingAs(userWithRole(Role::Admin))->from(route('staff.index', ['search' => 'siti']))
        ->post(route('staff.store'), newStaff())->assertRedirect(route('staff.index', ['search' => 'siti']));
});
