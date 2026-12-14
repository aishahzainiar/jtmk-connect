<?php

use App\Enums\EmploymentStatus;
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
        'email' => '', 'phone' => '',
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
        ->post(route('staff.store'), newStaff(['unit_id' => null, 'unit_name' => 'Unit Baharu']))
        ->assertSessionHasNoErrors();

    $unit = Unit::query()->where('name', 'Unit Baharu')->sole();
    expect($unit->code)->toBeNull()
        ->and(Staff::query()->sole()->unit_id)->toBe($unit->id);

    $this->get(route('staff.index'))->assertInertia(fn (Assert $page) => $page->where('units.1.name', 'Unit Baharu'));
});

it('offers the designations and positions that staff already have', function () {
    $this->actingAs(userWithRole(Role::Admin));
    $this->post(route('staff.store'), newStaff(['designation' => 'Gred Baharu', 'position' => 'Jawatan Baharu']));
    $this->post(route('staff.store'), newStaff(['staff_no' => 'PSIS-9002', 'designation' => 'Gred Baharu']));

    $this->get(route('staff.index'))->assertInertia(fn (Assert $page) => $page
        ->where('designations', ['Gred Baharu'])->where('positions', ['Jawatan Baharu']));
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
    'new unit that exists' => [['unit_id' => '', 'unit_name' => 'Program Teknologi Digital'], 'unit_name'],
    'old and new unit together' => [['unit_name' => 'Unit Baharu'], 'unit_name'],
    'bad email' => [['email' => 'bukan-emel'], 'email'],
    'bad phone' => [['phone' => 'telefon'], 'phone'],
    'phone too short' => [['phone' => '12345'], 'phone'],
    'staff code with a space' => [['staff_no' => 'PSIS 9001'], 'staff_no'],
    'staff code with symbols' => [['staff_no' => 'PSIS#9001'], 'staff_no'],
    'name with numbers' => [['full_name' => 'Siti 123'], 'full_name'],
    'name too short' => [['full_name' => 'A'], 'full_name'],
]);

it('accepts the ways names and phone numbers are written', function (string $name, string $phone) {
    $this->actingAs(userWithRole(Role::Admin))
        ->post(route('staff.store'), newStaff(['staff_no' => 'psis-9001', 'full_name' => $name, 'phone' => $phone]))->assertSessionHasNoErrors();

    $staff = Staff::query()->sole();
    expect($staff->staff_no)->toBe('PSIS-9001')
        ->and($staff->full_name)->toBe($name)
        ->and($staff->employment_status)->toBe(EmploymentStatus::Active);
})->with([
    ['Nur\'Ain binti Abd. Rahman', '03-1234 5678'],
    ['Kavitha A/P Raj', '+60 12-345 6789'],
    ['Lim Wei-Ling @ Aisyah', '(03) 12345678'],
]);

it('refuses an email address of another staff member', function () {
    Staff::factory()->create(['email' => 'ada@example.com']);

    $this->actingAs(userWithRole(Role::Admin))->post(route('staff.store'), newStaff(['email' => 'Ada@example.com']))->assertSessionHasErrors('email');
});

it('names the fields as they are on the form', function () {
    $this->actingAs(userWithRole(Role::Admin))->post(route('staff.store'), [])
        ->assertSessionHasErrors(['staff_no' => 'Kod nama diperlukan.', 'unit_id' => 'Trek diperlukan.']);
});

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
