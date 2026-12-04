<?php

use App\Enums\Role;
use App\Models\User;

it('blocks deactivated accounts without revealing them to people who do not know the password', function () {
    $user = User::factory()->create(['is_active' => false]);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => __('auth.inactive')]);
    $this->assertGuest();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong'])
        ->assertSessionHasErrors(['email' => __('auth.failed')]);
});

it('signs out a user who is deactivated while logged in', function () {
    $user = userWithRole(Role::Staff);
    $this->actingAs($user)->get(route('dashboard'))->assertOk();

    $user->forceFill(['is_active' => false])->save();

    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('records the last login', function () {
    $user = userWithRole(Role::Staff);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('dashboard'));

    expect($user->refresh()->last_login_at)->not->toBeNull();
});

it('answers password reset requests the same way for known and unknown emails', function () {
    $user = User::factory()->create();

    foreach ([$user->email, 'nobody@example.com'] as $email) {
        $this->from(route('password.request'))->post(route('password.email'), ['email' => $email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', __('passwords.sent'));
    }
});
