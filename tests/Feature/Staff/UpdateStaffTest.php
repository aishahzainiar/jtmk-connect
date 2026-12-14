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
function editedStaff(Staff $staff, array $changes = []): array
{
    return [...$staff->only(['staff_no', 'full_name', 'designation', 'position', 'unit_id', 'email', 'phone']), ...$changes];
}

function someone(): Staff
{
    return Staff::factory()->create([
        'staff_no' => 'PSIS-1', 'full_name' => 'Nama Lama', 'designation' => 'Pensyarah DH44', 'position' => 'Ketua Program',
        'email' => 'lama@example.com', 'phone' => '03-1234 5678',
    ]);
}

it('lets admins and super admins edit staff and records only what changed', function (Role $role) {
    $staff = someone();
    $admin = userWithRole($role);

    $this->actingAs($admin)->from(route('staff.index', ['search' => 'nama']))
        ->put(route('staff.update', $staff), editedStaff($staff, ['full_name' => 'Nama Baharu', 'position' => '']))
        ->assertSessionHasNoErrors()->assertRedirect(route('staff.index', ['search' => 'nama']));

    expect($staff->refresh()->full_name)->toBe('Nama Baharu')
        ->and($staff->position)->toBeNull()
        ->and($staff->staff_no)->toBe('PSIS-1');

    $entry = AuditLog::query()->where('event', 'staff_updated')->sole();
    expect($entry->causer_id)->toBe($admin->id)
        ->and($entry->attribute_changes->get('old'))->toEqual(['full_name' => 'Nama Lama', 'position' => 'Ketua Program'])
        ->and($entry->attribute_changes->get('attributes'))->toEqual(['full_name' => 'Nama Baharu', 'position' => null]);
})->with([Role::Admin, Role::SuperAdmin]);

it('records nothing when nothing changed', function () {
    $staff = someone();

    $this->actingAs(userWithRole(Role::Admin))->put(route('staff.update', $staff), editedStaff($staff))->assertSessionHasNoErrors();

    expect(AuditLog::query()->where('event', 'staff_updated')->exists())->toBeFalse();
});

it('can move someone to a new unit', function () {
    $staff = someone();

    $this->actingAs(userWithRole(Role::Admin))
        ->put(route('staff.update', $staff), editedStaff($staff, ['unit_id' => null, 'unit_name' => 'Trek Baharu']))
        ->assertSessionHasNoErrors();

    expect($staff->refresh()->unit->name)->toBe('Trek Baharu')
        ->and(AuditLog::query()->where('event', 'staff_updated')->sole()->attribute_changes->get('attributes'))->toBe(['unit' => 'Trek Baharu']);
});

it('lets someone keep a unit that is no longer in use, but nobody else choose it', function () {
    $staff = someone();
    $staff->unit->update(['is_active' => false]);
    $other = Staff::factory()->for(Unit::query()->create(['name' => 'Lain', 'code' => 'LAIN']))->create();
    $this->actingAs(userWithRole(Role::Admin));

    $this->put(route('staff.update', $staff), editedStaff($staff, ['phone' => '']))->assertSessionHasNoErrors();
    $this->put(route('staff.update', $other), editedStaff($other, ['unit_id' => $staff->unit_id]))->assertSessionHasErrors('unit_id');
});

it('refuses the code or email of someone else and other wrong details', function (array $changes, string $field) {
    Staff::factory()->create(['staff_no' => 'PSIS-2', 'email' => 'lain@example.com']);
    $staff = someone();

    $this->actingAs(userWithRole(Role::Admin))->put(route('staff.update', $staff), editedStaff($staff, $changes))->assertSessionHasErrors($field);

    expect($staff->refresh()->staff_no)->toBe('PSIS-1');
})->with([
    'used code' => [['staff_no' => 'psis-2'], 'staff_no'],
    'used email' => [['email' => 'lain@example.com'], 'email'],
    'no name' => [['full_name' => ''], 'full_name'],
    'bad phone' => [['phone' => '123'], 'phone'],
    'no unit' => [['unit_id' => ''], 'unit_id'],
]);

it('is closed to normal staff, who do not receive ids either', function () {
    $staff = someone();
    $this->actingAs(userWithRole(Role::Staff));

    $this->put(route('staff.update', $staff), editedStaff($staff, ['full_name' => 'Nama Baharu']))->assertForbidden();
    $this->get(route('staff.index'))->assertInertia(fn (Assert $page) => $page
        ->where('isManager', false)->where('positions', [])->missing('staff.data.0.id')->missing('staff.data.0.unit_id'));
    expect($staff->refresh()->full_name)->toBe('Nama Lama');
});
