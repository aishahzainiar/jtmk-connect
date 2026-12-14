<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Room;
use App\Models\Staff;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->room = Room::query()->where('name', 'Makmal 1')->sole();
    $this->keeper = Staff::factory()->create(['full_name' => 'STAF PENYELIA']);
});

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function roomForm(array $changes = []): array
{
    return ['name' => 'Makmal Rangkaian', 'location' => 'Aras 2', 'capacity' => '30', 'description' => 'Untuk kursus rangkaian.', 'equipment' => "30 komputer\nProjektor", 'supervisor_id' => '', ...$changes];
}

it('has eleven laboratories and nine lecture rooms', function () {
    expect(Room::query()->where('type', 'lab')->count())->toBe(11)
        ->and(Room::query()->where('type', 'lecture')->count())->toBe(9);

    $this->actingAs(userWithRole(Role::Staff))->get(route('facilities'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('facilities')->has('rooms', 20)->where('staff', null));
});

it('lets administrators change a room, which everyone can then read', function (Role $role) {
    $this->actingAs(userWithRole($role))->put(route('facilities.update', $this->room), roomForm(['supervisor_id' => $this->keeper->id, 'type' => 'lecture']))->assertSessionHasNoErrors();

    $this->actingAs(userWithRole(Role::Staff))->get(route('facilities'))->assertInertia(fn (Assert $page) => $page
        ->where('rooms.0.name', 'Makmal Rangkaian')->where('rooms.0.type', 'lab')->where('rooms.0.capacity', 30)
        ->where('rooms.0.equipment', "30 komputer\nProjektor")
        ->where('rooms.0.supervisor.name', 'STAF PENYELIA'));
    expect(AuditLog::query()->where('event', 'room_updated')->sole()->attribute_changes->get('attributes'))->toMatchArray(['room_supervisor' => 'STAF PENYELIA', 'room_capacity' => '30']);
})->with([Role::Admin, Role::SuperAdmin]);

it('does not let staff change a room', function () {
    $this->actingAs(userWithRole(Role::Staff))->put(route('facilities.update', $this->room), roomForm())->assertForbidden();
    expect($this->room->refresh()->name)->toBe('Makmal 1');
});

it('does not accept impossible values', function (array $changes, string $field) {
    $this->actingAs(userWithRole(Role::Admin))->put(route('facilities.update', $this->room), roomForm($changes))->assertSessionHasErrors($field);
})->with([
    'no name' => [['name' => ''], 'name'],
    'the name of another room' => [['name' => 'Makmal 2'], 'name'],
    'no people' => [['capacity' => '0'], 'capacity'],
    'unknown supervisor' => [['supervisor_id' => '999999'], 'supervisor_id'],
]);

it('no longer shows a supervisor who left', function () {
    $this->room->update(['supervisor_id' => $this->keeper->id]);
    $this->keeper->update(['employment_status' => 'retired']);

    $this->actingAs(userWithRole(Role::Staff))->get(route('facilities'))->assertDontSee('STAF PENYELIA');
    $this->actingAs(userWithRole(Role::Admin))->put(route('facilities.update', $this->room), roomForm(['supervisor_id' => $this->keeper->id]))->assertSessionHasErrors('supervisor_id');
});
