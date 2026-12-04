<?php

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;

it('cannot be changed or emptied through the application', function (Closure $attempt) {
    Audit::record(AuditEvent::Login, userWithRole(Role::Staff));
    $before = AuditLog::query()->sole()->getAttributes();

    expect(fn () => $attempt(AuditLog::query()->sole()))->toThrow(LogicException::class)
        ->and(AuditLog::query()->sole()->getAttributes())->toBe($before);
})->with([
    'save' => [fn (AuditLog $entry) => $entry->forceFill(['event' => 'x'])->save()],
    'update' => [fn () => AuditLog::query()->where('id', '>', 0)->update(['event' => 'x'])],
    'delete' => [fn (AuditLog $entry) => $entry->delete()],
    'mass delete' => [fn () => AuditLog::query()->delete()],
    'truncate' => [fn () => AuditLog::query()->truncate()],
    'increment' => [fn () => AuditLog::query()->increment('subject_id')],
    'upsert' => [fn (AuditLog $entry) => AuditLog::query()->upsert([['id' => $entry->id, 'description' => 'x']], ['id'], ['description'])],
    'clean-up command' => [function () {
        test()->travel(200)->years();
        test()->artisan('activitylog:clean', ['--force' => true, '--days' => 1])->run();
    }],
]);

it('has one route, for reading', function () {
    $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => str_contains($route->uri(), 'audit'));

    expect($routes)->toHaveCount(1)->and($routes->first()->methods())->toBe(['GET', 'HEAD']);
});

it('records account changes without passwords or secrets', function () {
    $user = userWithRole(Role::Staff);
    $this->actingAs($user);

    $this->patch(route('profile.update'), ['name' => 'Nama Baharu', 'email' => $user->email]);
    $this->patch(route('profile.update'), ['name' => 'Nama Baharu', 'email' => $user->email]);
    $this->put(route('user-password.update'), ['current_password' => 'password', 'password' => 'rahsia-besar', 'password_confirmation' => 'rahsia-besar']);

    $entries = AuditLog::query()->orderBy('id')->get();
    expect($entries->pluck('event')->all())->toBe(['profile_updated', 'password_changed'])
        ->and($entries[0]->attribute_changes?->get('attributes'))->toBe(['name' => 'Nama Baharu'])
        ->and($entries->toJson())->not->toContain('rahsia-besar', $user->refresh()->password);
});

it('records two-factor login being turned on and off, but not an unfinished setup', function () {
    $user = userWithRole(Role::Staff);
    $this->actingAs($user);
    $this->mock(TwoFactorAuthenticationProvider::class, function ($mock) {
        $mock->shouldReceive('generateSecretKey')->andReturn('SECRET');
        $mock->shouldReceive('verify')->andReturn(true);
    });

    app(EnableTwoFactorAuthentication::class)($user);
    app(DisableTwoFactorAuthentication::class)($user);
    expect(AuditLog::query()->count())->toBe(0);

    app(EnableTwoFactorAuthentication::class)($user);
    app(ConfirmTwoFactorAuthentication::class)($user, '123456');
    app(DisableTwoFactorAuthentication::class)($user);
    expect(AuditLog::query()->orderBy('id')->pluck('event')->all())->toBe(['two_factor_enabled', 'two_factor_disabled']);
});

it('filters entries by event, person and date', function () {
    $staff = userWithRole(Role::Staff);
    $admin = userWithRole(Role::SuperAdmin);
    $this->travelTo('2026-11-18 23:30', fn () => Audit::record(AuditEvent::Login, $staff, by: $staff));
    $this->travelTo('2026-11-19 00:30', fn () => Audit::record(AuditEvent::PasswordChanged, $admin, by: $admin));
    $this->actingAs($admin);

    foreach ([['event' => 'login'], ['user' => $staff->id], ['date' => '2026-11-18']] as $filter) {
        $this->get(route('audit.index', $filter))
            ->assertInertia(fn (Assert $page) => $page->has('entries.data', 1)->where('entries.data.0.event', 'login')->where('entries.data.0.user', $staff->name));
    }

    $this->get(route('audit.index'))->assertInertia(fn (Assert $page) => $page->has('entries.data', 2));
});

it('has a label for every event and recorded field in both languages', function (string $locale) {
    $labels = (require lang_path("{$locale}/ui.php"))['audit'];

    foreach (AuditEvent::cases() as $event) {
        expect($labels['event'])->toHaveKey($event->value);
    }
    foreach (['name', 'email', 'role', 'staff', ...array_keys(Settings::DEFAULTS)] as $field) {
        expect($labels['field'])->toHaveKey($field);
    }
})->with(['ms', 'en']);
