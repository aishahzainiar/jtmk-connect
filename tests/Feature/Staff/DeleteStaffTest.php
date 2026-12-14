<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Invitation;
use App\Models\Staff;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('lets admins and super admins delete staff, and keeps the record in the archive', function (Role $role) {
    $staff = Staff::factory()->create();
    $admin = userWithRole($role);

    $this->actingAs($admin)->delete(route('staff.destroy', $staff))->assertSessionHasNoErrors()->assertRedirect(route('staff.index'));

    $this->assertSoftDeleted($staff);
    expect(AuditLog::query()->where('event', 'staff_deleted')->sole()->causer_id)->toBe($admin->id);
    $this->get(route('staff.index'))->assertInertia(fn (Assert $page) => $page->where('staff.total', 0));
})->with([Role::Admin, Role::SuperAdmin]);

it('refuses while the person has an active account', function () {
    $staff = Staff::factory()->create();
    $user = User::factory()->create(['staff_id' => $staff->id, 'is_active' => true]);
    $this->actingAs(userWithRole(Role::Admin));

    $this->delete(route('staff.destroy', $staff))->assertSessionHasErrors('staff');
    $this->assertNotSoftDeleted($staff);

    $user->forceFill(['is_active' => false])->save();
    $this->delete(route('staff.destroy', $staff))->assertSessionHasNoErrors();
    $this->assertSoftDeleted($staff);
});

it('cancels a waiting invitation', function () {
    $staff = Staff::factory()->create();
    $admin = userWithRole(Role::Admin);
    $invitation = Invitation::query()->create([
        'email' => 'baharu@example.com', 'role' => Role::Staff, 'staff_id' => $staff->id,
        'token_hash' => Invitation::hash('token'), 'expires_at' => now()->addDay(), 'invited_by' => $admin->id,
    ]);

    $this->actingAs($admin)->delete(route('staff.destroy', $staff));

    expect($invitation->refresh()->isWaiting())->toBeFalse();
});

it('still shows pages with old attendance of someone who was deleted', function () {
    $staff = Staff::factory()->create();
    attendance($staff, 'CR');
    $staff->delete();
    $this->actingAs(userWithRole(Role::Admin));

    foreach (['dashboard', 'attendance.index', 'calendar.index', 'reports.index'] as $page) {
        $this->get(route($page, ['date' => WORKING_DAY]))->assertOk();
    }
});

it('is closed to normal staff', function () {
    $staff = Staff::factory()->create();

    $this->actingAs(userWithRole(Role::Staff))->delete(route('staff.destroy', $staff))->assertForbidden();

    $this->assertNotSoftDeleted($staff);
});
