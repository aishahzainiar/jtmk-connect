<?php

use App\Enums\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;

beforeEach(fn () => config(['jtmk.require_two_factor' => true]));

it('keeps administrators on the security page until two-factor login is on', function (Role $role) {
    $user = userWithRole($role);
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

    $this->get(route('dashboard'))->assertStatus(303)->assertRedirect(route('security.edit'));
    $this->get(route('profile.edit'))->assertRedirect(route('security.edit'));
    $this->patch(route('profile.update'), ['name' => 'Lain', 'email' => $user->email])->assertRedirect(route('security.edit'));
    $this->get(route('security.edit'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('twoFactorRequired', true));

    // Starting the setup is not enough. It must be confirmed with a code.
    app(EnableTwoFactorAuthentication::class)($user);
    $this->get(route('two-factor.qr-code'))->assertOk();
    $this->get(route('dashboard'))->assertRedirect(route('security.edit'));

    $user->forceFill(['two_factor_confirmed_at' => now()])->save();
    $this->get(route('dashboard'))->assertOk();
    expect($user->refresh()->name)->not->toBe('Lain');
})->with([Role::Admin, Role::SuperAdmin]);

it('can be left by logging out', function () {
    $this->actingAs(userWithRole(Role::Admin))->post(route('logout'))->assertRedirect();
    $this->assertGuest();
});

it('does not apply to normal staff', function () {
    $this->actingAs(userWithRole(Role::Staff))->get(route('dashboard'))->assertOk();
});

it('applies as soon as someone is promoted', function () {
    $user = userWithRole(Role::Staff);
    $this->actingAs($user)->get(route('dashboard'))->assertOk();

    $user->syncRoles([Role::Admin]);
    $this->actingAs(User::query()->findOrFail($user->id))->get(route('dashboard'))->assertRedirect(route('security.edit'));
});

it('cannot be turned off in production', function () {
    $read = function (string $environment): bool {
        $original = $_SERVER['APP_ENV'] ?? null;
        $_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = $environment;
        $value = (require config_path('jtmk.php'))['require_two_factor'];
        $_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = $original;

        return $value;
    };

    // phpunit.xml sets REQUIRE_TWO_FACTOR to false.
    expect($read('production'))->toBeTrue()->and($read('testing'))->toBeFalse();
});
