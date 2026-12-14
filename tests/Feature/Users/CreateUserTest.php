<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Invitation;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Notification::fake());

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function newUser(array $changes = []): array
{
    return [
        'name' => 'Orang Baharu', 'email' => 'baharu@example.com', 'role' => 'staff',
        'password' => 'kata-laluan-pertama', 'password_confirmation' => 'kata-laluan-pertama',
        ...$changes,
    ];
}

it('adds an account that can log in immediately, without an email', function () {
    $staff = Staff::factory()->create();

    $this->actingAs(userWithRole(Role::SuperAdmin))
        ->post(route('users.store'), newUser(['email' => ' Baharu@Example.com ', 'role' => 'admin', 'staff_id' => $staff->id]))
        ->assertSessionHasNoErrors()->assertRedirect(route('users.index'));

    $user = User::query()->where('email', 'baharu@example.com')->sole();
    expect($user->staff_id)->toBe($staff->id)
        ->and($user->getRoleNames()->all())->toBe(['admin'])
        ->and($user->is_active)->toBeTrue();
    Notification::assertNothingSent();

    $this->post(route('logout'));
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'kata-laluan-pertama'])->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
});

it('records who added the account, but never the password', function () {
    $admin = userWithRole(Role::SuperAdmin);
    $this->actingAs($admin)->post(route('users.store'), newUser());

    $entry = AuditLog::query()->where('event', 'user_created')->sole();
    expect($entry->causer_id)->toBe($admin->id)
        ->and(json_encode(AuditLog::query()->get()))->not->toContain('kata-laluan-pertama');
});

it('refuses wrong details', function (array $changes, string $field) {
    $this->actingAs(userWithRole(Role::SuperAdmin))
        ->post(route('users.store'), newUser($changes))->assertSessionHasErrors($field);

    expect(User::query()->where('email', 'baharu@example.com')->exists())->toBeFalse();
})->with([
    'no name' => [['name' => ''], 'name'],
    'not an email' => [['email' => 'bukan-emel'], 'email'],
    'unknown role' => [['role' => 'boss'], 'role'],
    'different passwords' => [['password_confirmation' => 'lain'], 'password'],
    'unknown staff' => [['staff_id' => 999999], 'staff_id'],
]);

it('refuses an email address or staff record that already has an account', function () {
    $staff = Staff::factory()->create();
    User::factory()->create(['email' => 'ada@example.com'])->forceFill(['staff_id' => $staff->id])->save();
    $this->actingAs(userWithRole(Role::SuperAdmin));

    $this->post(route('users.store'), newUser(['email' => 'ada@example.com']))->assertSessionHasErrors('email');
    $this->post(route('users.store'), newUser(['staff_id' => $staff->id]))->assertSessionHasErrors('staff_id');
});

it('cancels a waiting invitation for the same person', function () {
    $this->actingAs(userWithRole(Role::SuperAdmin));
    $this->post(route('users.invitations.store'), ['email' => 'baharu@example.com', 'role' => 'staff'])->assertSessionHasNoErrors();

    $this->post(route('users.store'), newUser())->assertSessionHasNoErrors();

    expect(Invitation::query()->waiting()->count())->toBe(0);
});

it('is closed to admins and staff', function (Role $role) {
    $this->actingAs(userWithRole($role));

    $this->post(route('users.store'), newUser())->assertForbidden();
    expect(User::query()->count())->toBe(1);
})->with([Role::Admin, Role::Staff]);

it('lets only a super admin add administrators when the permission is given to admins', function () {
    $admin = userWithRole(Role::Admin);
    $admin->givePermissionTo('users.view', 'users.invite');
    $this->actingAs($admin);

    $this->get(route('users.index'))->assertInertia(fn (Assert $page) => $page->where('accountForm.roles', ['staff']));
    $this->post(route('users.store'), newUser(['role' => 'super-admin']))->assertForbidden();
    $this->post(route('users.store'), newUser())->assertSessionHasNoErrors();
});
