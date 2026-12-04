<?php

use App\Actions\Users\ChangeUserRole;
use App\Actions\Users\ChangeUserStatus;
use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role as RoleModel;

/** @return list<array{string, string, array<string, mixed>}> */
function userActions(): array
{
    return [
        ['patch', 'users.role', ['role' => 'admin']],
        ['patch', 'users.status', ['is_active' => false]],
        ['patch', 'users.staff', ['staff_id' => null]],
        ['post', 'users.password-reset', []],
        ['delete', 'users.two-factor', []],
    ];
}

it('refuses every account action to staff and admins', function (Role $role) {
    $target = User::factory()->withTwoFactor()->create()->assignRole(Role::Staff);
    $this->actingAs(userWithRole($role));

    foreach (userActions() as [$method, $route, $data]) {
        $this->{$method}(route($route, $target), $data)->assertForbidden();
    }

    $this->get(route('users.show', $target))->assertForbidden();
    expect($target->refresh()->is_active)->toBeTrue()->and($target->hasRole(Role::Staff))->toBeTrue();
})->with([Role::Staff, Role::Admin]);

it('keeps administrator accounts out of reach when user management is given to admins', function () {
    RoleModel::findByName('admin')->givePermissionTo(['users.view', 'users.invite', 'users.deactivate', 'users.manage-admins']);
    $admin = userWithRole(Role::Admin);
    $staff = User::factory()->withTwoFactor()->create()->assignRole(Role::Staff);

    foreach ([userWithRole(Role::SuperAdmin), userWithRole(Role::Admin)] as $target) {
        foreach (['changeRole', 'changeStatus', 'linkStaff', 'sendPasswordReset', 'resetTwoFactor'] as $ability) {
            expect($admin->can($ability, $target))->toBeFalse($ability);
        }
    }

    expect($admin->can('changeStatus', $staff))->toBeTrue()
        ->and($admin->can('sendPasswordReset', $staff))->toBeTrue()
        // Nobody but a Super Admin appoints administrators, whatever permissions the role was given.
        ->and($admin->can('changeRole', $staff))->toBeFalse()
        ->and($admin->can('resetTwoFactor', $staff))->toBeFalse();

    $this->actingAs($admin)->post(route('users.invitations.store'), ['email' => 'x@example.com', 'role' => 'admin'])->assertForbidden();
});

it('lets a Super Admin change a role and records it', function () {
    $actor = userWithRole(Role::SuperAdmin);
    $target = userWithRole(Role::Staff);

    $this->actingAs($actor)->patch(route('users.role', $target), ['role' => 'admin'])->assertRedirect(route('users.show', $target));

    $entry = AuditLog::query()->where('event', AuditEvent::RoleChanged)->sole();
    expect($target->refresh()->getRoleNames()->all())->toBe(['admin'])
        ->and($entry->causer?->is($actor))->toBeTrue()
        ->and($entry->subject?->is($target))->toBeTrue()
        ->and($entry->attribute_changes?->all())->toBe(['old' => ['role' => 'staff'], 'attributes' => ['role' => 'admin']])
        ->and($entry->ip_address)->toBe('127.0.0.1');

    $this->patch(route('users.role', $target), ['role' => 'owner'])->assertSessionHasErrors('role');
});

it('does not let anyone change their own role or status', function () {
    $actor = userWithRole(Role::SuperAdmin);
    userWithRole(Role::SuperAdmin);
    $this->actingAs($actor);

    $this->patch(route('users.role', $actor), ['role' => 'staff'])->assertForbidden();
    $this->patch(route('users.status', $actor), ['is_active' => false])->assertForbidden();
    $this->delete(route('users.two-factor', $actor))->assertForbidden();
});

it('never removes the last active Super Admin', function () {
    $last = userWithRole(Role::SuperAdmin);
    $inactive = userWithRole(Role::SuperAdmin);
    $inactive->forceFill(['is_active' => false])->save();

    expect(fn () => app(ChangeUserRole::class)->handle($last, Role::Staff))->toThrow(ValidationException::class)
        ->and(fn () => app(ChangeUserStatus::class)->handle($last, false))->toThrow(ValidationException::class)
        ->and($last->refresh()->is_active)->toBeTrue()
        ->and($last->isSuperAdmin())->toBeTrue()
        ->and(AuditLog::query()->count())->toBe(0);

    // With a second active one, it is allowed.
    $inactive->forceFill(['is_active' => true])->save();
    app(ChangeUserRole::class)->handle($last, Role::Staff);
    expect($last->refresh()->hasRole(Role::Staff))->toBeTrue();
});

it('signs a deactivated user out everywhere', function () {
    config(['session.driver' => 'database']);
    $target = userWithRole(Role::Staff);
    $other = userWithRole(Role::Staff);
    $token = $target->remember_token;
    foreach ([$target, $other] as $user) {
        DB::table('sessions')->insert(['id' => 'session-'.$user->id, 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
    }

    app(ChangeUserStatus::class)->handle($target, false);

    expect(DB::table('sessions')->where('user_id', $target->id)->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('user_id', $other->id)->exists())->toBeTrue()
        ->and($target->refresh()->is_active)->toBeFalse()
        ->and($target->remember_token)->not->toBe($token);
});

it('lets a reactivated user log in again', function () {
    $target = userWithRole(Role::Staff);
    $this->actingAs(userWithRole(Role::SuperAdmin));

    $this->patch(route('users.status', $target), ['is_active' => false])->assertSessionHasNoErrors();
    $this->post(route('logout'));
    $this->post(route('login.store'), ['email' => $target->email, 'password' => 'password'])->assertSessionHasErrors('email');

    app(ChangeUserStatus::class)->handle($target, true);
    $this->post(route('login.store'), ['email' => $target->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
});

it('links a staff record that has no other account', function () {
    $target = userWithRole(Role::Staff);
    $free = Staff::factory()->create();
    $taken = Staff::factory()->create();
    userWithRole(Role::Staff)->forceFill(['staff_id' => $taken->id])->save();
    $this->actingAs(userWithRole(Role::SuperAdmin));

    $this->patch(route('users.staff', $target), ['staff_id' => $taken->id])->assertSessionHasErrors('staff_id');
    $this->patch(route('users.staff', $target), ['staff_id' => $free->id])->assertSessionHasNoErrors();
    expect($target->refresh()->staff_id)->toBe($free->id);

    $this->patch(route('users.staff', $target), ['staff_id' => ''])->assertSessionHasNoErrors();
    expect($target->refresh()->staff_id)->toBeNull()
        ->and(AuditLog::query()->where('event', AuditEvent::StaffLinked)->count())->toBe(2);
});

it('emails a password reset link, but not to a deactivated account', function () {
    Notification::fake();
    $target = userWithRole(Role::Staff);
    $this->actingAs(userWithRole(Role::SuperAdmin));

    $this->post(route('users.password-reset', $target))->assertSessionHasNoErrors();
    Notification::assertSentTo($target, ResetPassword::class);

    // Asking again at once is refused, and the administrator is told.
    $this->post(route('users.password-reset', $target))->assertSessionHasErrors('password');
    expect(AuditLog::query()->where('event', AuditEvent::PasswordResetSent)->count())->toBe(1);

    $target->forceFill(['is_active' => false])->save();
    $this->post(route('users.password-reset', $target))->assertForbidden();
});

it('resets the two-factor login of someone who lost their phone', function () {
    $target = User::factory()->withTwoFactor()->create()->assignRole(Role::Admin);
    $actor = userWithRole(Role::SuperAdmin);

    $this->actingAs($actor)->delete(route('users.two-factor', $target))->assertRedirect();

    expect($target->refresh()->hasEnabledTwoFactorAuthentication())->toBeFalse()
        ->and(AuditLog::query()->where('event', AuditEvent::TwoFactorDisabled)->sole()->causer?->is($actor))->toBeTrue();
});

it('filters the list and shows the activity of one person only', function () {
    $actor = userWithRole(Role::SuperAdmin);
    $target = userWithRole(Role::Staff);
    $other = userWithRole(Role::Staff);
    app(ChangeUserStatus::class)->handle($target, false);
    app(ChangeUserStatus::class)->handle($other, false);
    $this->actingAs($actor);

    $this->get(route('users.index', ['role' => 'staff', 'status' => 'inactive', 'search' => $target->email]))
        ->assertInertia(fn (Assert $page) => $page->has('users.data', 1)->where('users.data.0.id', $target->id)
            ->missing('users.data.0.password')->missing('users.data.0.two_factor_secret'));
    $this->get(route('users.show', $target))
        ->assertInertia(fn (Assert $page) => $page->has('activity.data', 1)->where('activity.data.0.subject', $target->name));
});
