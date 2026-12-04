<?php

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role as RoleModel;

it('creates the first Super Admin', function () {
    $this->artisan('jtmk:create-super-admin')
        ->expectsQuestion('Full name', 'Pemilik Sistem')
        ->expectsQuestion('Email', 'Pemilik@Example.com')
        ->expectsQuestion('Password', 'kata-laluan-panjang')
        ->expectsQuestion('Repeat the password', 'kata-laluan-panjang')
        ->assertSuccessful();

    $user = User::query()->sole();
    $entry = AuditLog::query()->sole();
    expect($user->email)->toBe('pemilik@example.com')
        ->and($user->isSuperAdmin())->toBeTrue()
        ->and(Hash::check('kata-laluan-panjang', $user->password))->toBeTrue()
        ->and($entry->event)->toBe(AuditEvent::SuperAdminCreated->value)
        ->and($entry->causer_id)->toBeNull();
});

it('refuses wrong input', function (string $email, string $password, string $repeat) {
    User::factory()->create(['email' => 'ada@example.com']);

    $this->artisan('jtmk:create-super-admin')
        ->expectsQuestion('Full name', 'Pemilik Sistem')
        ->expectsQuestion('Email', $email)
        ->expectsQuestion('Password', $password)
        ->expectsQuestion('Repeat the password', $repeat)
        ->assertFailed();

    expect(User::query()->count())->toBe(1);
})->with([
    'short password' => ['a@example.com', 'pendek', 'pendek'],
    'different passwords' => ['a@example.com', 'kata-laluan-satu', 'kata-laluan-dua'],
    'bad email' => ['bukan-emel', 'kata-laluan-satu', 'kata-laluan-satu'],
    'used email' => ['ada@example.com', 'kata-laluan-satu', 'kata-laluan-satu'],
]);

it('asks before creating another Super Admin', function () {
    userWithRole(Role::SuperAdmin);

    $this->artisan('jtmk:create-super-admin')
        ->expectsConfirmation('A Super Admin already exists. They can invite others inside the application. Create another one here?', 'no')
        ->assertFailed();
});

it('explains that the roles are missing', function () {
    RoleModel::query()->delete();

    $this->artisan('jtmk:create-super-admin')->expectsOutputToContain('db:seed')->assertFailed();
});

it('removes two-factor login from a locked-out account', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->artisan('jtmk:reset-two-factor', ['email' => $user->email])
        ->expectsConfirmation("Remove two-factor login from {$user->name}?", 'yes')
        ->assertSuccessful();
    expect($user->refresh()->hasEnabledTwoFactorAuthentication())->toBeFalse()
        ->and(AuditLog::query()->sole()->event)->toBe('two_factor_disabled');

    $this->artisan('jtmk:reset-two-factor', ['email' => $user->email])->assertFailed();
});
