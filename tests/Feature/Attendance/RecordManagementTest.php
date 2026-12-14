<?php

use App\Enums\RecordStatus;
use App\Enums\Role;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Staff;
use App\Models\User;
use App\Models\UserNotification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->owner = userWithRole(Role::SuperAdmin);
    $this->member = Staff::factory()->create(['full_name' => 'STAF AHLI']);
    $this->user = memberWithRole(Role::Staff, $this->member);
});

function memberWithRole(Role $role, Staff $staff): User
{
    $user = userWithRole($role);
    $user->forceFill(['staff_id' => $staff->id])->save();

    return $user;
}

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function recordForm(array $changes = []): array
{
    return ['category' => 'KL', 'start_date' => WORKING_DAY, 'end_date' => '', 'start_time' => '', 'end_time' => '', 'details' => 'Kursus Laravel', ...$changes];
}

it('lets staff and admins add a record for themselves only, which then waits', function (Role $role) {
    $other = Staff::factory()->create();
    $user = memberWithRole($role, Staff::factory()->create());

    $this->actingAs($user)->post(route('attendance.store'), recordForm(['staff_id' => $other->id, 'status' => 'confirmed']))->assertSessionHasNoErrors();

    $record = AttendanceRecord::query()->sole();
    expect($record->staff_id)->toBe($user->staff_id)
        ->and($record->status)->toBe(RecordStatus::Pending)
        ->and($record->verified_by)->toBeNull()
        ->and($record->end_date->toDateString())->toBe(WORKING_DAY);
})->with([Role::Staff, Role::Admin]);

it('refuses a record from an account without an active staff record', function () {
    $this->actingAs(userWithRole(Role::Staff))->post(route('attendance.store'), recordForm())->assertSessionHasErrors('category');
    $this->get(route('attendance.index'))->assertInertia(fn (Assert $page) => $page->where('options', null));

    $this->member->update(['employment_status' => 'retired']);
    $this->actingAs($this->user)->post(route('attendance.store'), recordForm())->assertSessionHasErrors('category');
    expect(AttendanceRecord::query()->count())->toBe(0);
});

it('lets a super admin add a verified record for anybody', function () {
    $this->actingAs($this->owner)->post(route('attendance.store'), recordForm())->assertSessionHasErrors('staff_id');
    $this->post(route('attendance.store'), recordForm(['staff_id' => $this->member->id]))->assertSessionHasNoErrors();

    $record = AttendanceRecord::query()->sole();
    expect($record->staff_id)->toBe($this->member->id)
        ->and($record->status)->toBe(RecordStatus::Confirmed)
        ->and($record->verified_by)->toBe($this->owner->id)
        ->and($record->verified_at)->not->toBeNull();
});

it('lets only a super admin verify, change and delete a record', function (Role $role) {
    $user = memberWithRole($role, Staff::factory()->create());
    $waiting = attendance($user->staff, 'KL', ['status' => RecordStatus::Pending, 'created_by' => $user->id]);
    $verified = attendance($this->member, 'KL');
    $this->actingAs($user);

    $this->patch(route('attendance.verify', $waiting))->assertForbidden();
    foreach ([$waiting, $verified] as $record) {
        $this->put(route('attendance.update', $record), recordForm())->assertForbidden();
        $this->delete(route('attendance.destroy', $record))->assertForbidden();
    }

    expect($waiting->refresh()->status)->toBe(RecordStatus::Pending);
})->with([Role::Staff, Role::Admin]);

it('lists a record only after it is verified', function () {
    $record = attendance($this->member, 'KL', ['status' => RecordStatus::Pending, 'created_by' => $this->user->id]);
    $url = route('attendance.index', ['date' => WORKING_DAY]);
    $admin = memberWithRole(Role::Admin, Staff::factory()->create());

    foreach ([$this->owner, $admin, $this->user] as $viewer) {
        $this->actingAs($viewer)->get($url)->assertInertia(fn (Assert $page) => $page->has('records.data', 0)->where('isManager', $viewer === $this->owner));
    }

    // The person and the Super Admin see it under "waiting". Nobody else does, not even an Admin.
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('waiting.total', 1)->where('waiting.records.0.id', $record->id));
    $this->actingAs($this->owner)->get($url)->assertInertia(fn (Assert $page) => $page->where('waiting.total', 1)->where('notifications.waiting_attendance', 1));
    $this->actingAs($admin)->get($url)->assertInertia(fn (Assert $page) => $page->where('waiting.total', 0)->where('notifications.waiting_attendance', 0))->assertDontSee('STAF AHLI');

    $this->actingAs($this->owner)->patch(route('attendance.verify', $record))->assertSessionHasNoErrors();

    foreach ([$this->owner, $admin, $this->user] as $viewer) {
        $this->actingAs($viewer)->get($url)->assertInertia(fn (Assert $page) => $page->where('waiting.total', 0)->where('records.data.0.staff_name', 'STAF AHLI'));
    }
    $this->actingAs($this->owner)->patch(route('attendance.verify', $record))->assertForbidden();
});

it('shows people the type of their own waiting leave, but not the names of others to choose from', function () {
    attendance($this->member, 'CS', ['status' => RecordStatus::Pending]);

    $this->actingAs($this->user)->get(route('attendance.index'))
        ->assertInertia(fn (Assert $page) => $page->where('waiting.records.0.category.code', 'CS')->where('options.staff', null));
});

it('tells super admins about a new record, and the person about the decision', function () {
    $types = fn (User $user): array => UserNotification::query()->where('user_id', $user->id)->orderBy('id')->pluck('type')->all();

    $this->actingAs($this->user)->post(route('attendance.store'), recordForm());
    expect($types($this->owner))->toBe(['attendance_waiting'])->and($types($this->user))->toBe([]);

    $this->actingAs($this->owner)->patch(route('attendance.verify', AttendanceRecord::query()->sole()));
    expect($types($this->owner))->toBe([])->and($types($this->user))->toBe(['attendance_verified']);

    $this->actingAs($this->user)->post(route('notifications.open', UserNotification::query()->sole()))
        ->assertRedirect(route('attendance.index', ['date' => WORKING_DAY]));

    $this->post(route('attendance.store'), recordForm(['start_date' => '2026-11-25']));
    $this->actingAs($this->owner)->delete(route('attendance.destroy', AttendanceRecord::query()->waiting()->sole()));
    expect($types($this->owner))->toBe([])->and($types($this->user))->toBe(['attendance_verified', 'attendance_refused']);
});

it('keeps a deleted record in the database and everything in the audit log', function () {
    $record = attendance($this->member, 'KL');

    $this->actingAs($this->owner)->put(route('attendance.update', $record), recordForm(['category' => 'MS', 'start_time' => '09:00', 'end_time' => '10:30']))->assertSessionHasNoErrors();
    expect($record->refresh()->start_time)->toBe('09:00:00')->and($record->category->code)->toBe('MS')
        ->and($record->status)->toBe(RecordStatus::Confirmed)->and($record->staff_id)->toBe($this->member->id);

    $this->delete(route('attendance.destroy', $record))->assertSessionHasNoErrors();
    expect($record->refresh()->trashed())->toBeTrue()
        ->and(AuditLog::query()->pluck('event')->all())->toContain('attendance_updated', 'attendance_deleted');
    $this->get(route('attendance.index', ['date' => WORKING_DAY]))->assertInertia(fn (Assert $page) => $page->has('records.data', 0));
});

it('does not accept impossible values', function (array $changes, string $field) {
    $this->actingAs($this->user)->post(route('attendance.store'), recordForm($changes))->assertSessionHasErrors($field);
    expect(AttendanceRecord::query()->count())->toBe(0);
})->with([
    'no category' => [['category' => ''], 'category'],
    'unknown category' => [['category' => 'XX'], 'category'],
    'no date' => [['start_date' => ''], 'start_date'],
    'ends before it starts' => [['end_date' => '2026-11-17'], 'end_date'],
    'only a start time' => [['start_time' => '09:00'], 'end_time'],
    'times in the wrong order' => [['start_time' => '10:00', 'end_time' => '09:00'], 'end_time'],
    'details too long' => [['details' => str_repeat('a', 256)], 'details'],
]);

it('ignores times for leave, which is always for whole days', function () {
    $this->actingAs($this->user)->post(route('attendance.store'), recordForm(['category' => 'CR', 'start_time' => '09:00', 'end_time' => '10:00']))->assertSessionHasNoErrors();
    expect(AttendanceRecord::query()->sole()->start_time)->toBeNull();
});

it('refuses the same record twice', function () {
    $this->actingAs($this->user)->post(route('attendance.store'), recordForm())->assertSessionHasNoErrors();
    $this->post(route('attendance.store'), recordForm(['details' => 'Lain']))->assertSessionHasErrors('start_date');
    expect(AttendanceRecord::query()->count())->toBe(1);
});

it('does not verify two records that cannot both be true', function (array $first, array $second, bool $clashes) {
    attendance($this->member, ...$first);
    $record = attendance($this->member, $second[0], [...($second[1] ?? []), 'status' => RecordStatus::Pending]);

    $response = $this->actingAs($this->owner)->patch(route('attendance.verify', $record));

    $clashes ? $response->assertSessionHasErrors('start_date') : $response->assertSessionHasNoErrors();
    expect($record->refresh()->status)->toBe($clashes ? RecordStatus::Pending : RecordStatus::Confirmed);
})->with([
    'two kinds of leave' => [['CR'], ['CS'], true],
    'two whole-day movements' => [['KL'], ['UR'], true],
    'times that overlap' => [['MS', ['start_time' => '09:00', 'end_time' => '10:00']], ['UR', ['start_time' => '09:30', 'end_time' => '11:00']], true],
    'times that touch' => [['MS', ['start_time' => '09:00', 'end_time' => '10:00']], ['UR', ['start_time' => '10:00', 'end_time' => '11:00']], false],
    'leave and a movement' => [['CR'], ['KL'], false],
    'present and leave' => [['HP'], ['CR'], true],
    'present and a whole-day movement' => [['HP'], ['KL'], true],
    'present and a meeting' => [['HP'], ['MS', ['start_time' => '09:00', 'end_time' => '10:00']], false],
    'other dates' => [['CR', ['start_date' => '2026-11-16', 'end_date' => '2026-11-17']], ['CS'], false],
]);

it('moves the rights of roles that already exist', function () {
    $migration = require database_path('migrations/2026_12_14_000010_only_super_admins_verify_attendance.php');
    $can = fn (Role $role, string $permission): bool => userWithRole($role)->can($permission);

    $migration->down();
    expect($can(Role::Admin, 'attendance.verify'))->toBeTrue()->and($can(Role::Staff, 'attendance.create'))->toBeFalse();

    $migration->up();
    expect($can(Role::Admin, 'attendance.verify'))->toBeFalse()
        ->and($can(Role::Admin, 'attendance.create'))->toBeTrue()
        ->and($can(Role::Staff, 'attendance.create'))->toBeTrue()
        ->and($can(Role::SuperAdmin, 'attendance.verify'))->toBeTrue();
});
