<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

const STAFF_PAGES = ['dashboard', 'staff.index', 'staff.experts', 'facilities', 'attendance.index', 'attendance-reports.index', 'action-plans.index', 'info.index', 'links.index', 'notices.index', 'calendar.index', 'notifications.index', 'install'];
const ADMIN_PAGES = ['announcements.index', 'reports.index'];
const SUPER_ADMIN_PAGES = ['users.index', 'system.index', 'audit.index'];

it('opens exactly the pages each role may see', function (Role $role, array $allowed, array $forbidden) {
    $this->actingAs(userWithRole($role));

    foreach ($allowed as $name) {
        $this->get(route($name))->assertOk();
    }

    foreach ($forbidden as $name) {
        $this->get(route($name))->assertForbidden();
    }
})->with([
    'staff' => [Role::Staff, STAFF_PAGES, [...ADMIN_PAGES, ...SUPER_ADMIN_PAGES]],
    'admin' => [Role::Admin, [...STAFF_PAGES, ...ADMIN_PAGES], SUPER_ADMIN_PAGES],
    'super admin' => [Role::SuperAdmin, [...STAFF_PAGES, ...ADMIN_PAGES, ...SUPER_ADMIN_PAGES], []],
]);

it('sends guests to the login page', function (string $name) {
    $this->get(route($name))->assertRedirect(route('login'));
})->with([...STAFF_PAGES, ...ADMIN_PAGES, ...SUPER_ADMIN_PAGES]);

it('gives a signed-in user without a role nothing', function () {
    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertForbidden();
});

it('protects every route with a permission unless it is listed here', function () {
    $public = ['/', 'up', 'locale', 'login', 'forgot-password', 'reset-password', 'reset-password/{token}', 'two-factor-challenge', 'invitation/{token}'];
    $ownAccount = ['logout', 'install', 'settings', 'user/confirm-password', 'user/confirmed-password-status'];

    $unprotected = collect(Route::getRoutes()->getRoutes())
        ->reject(fn (RoutingRoute $route): bool => in_array($route->uri(), [...$public, ...$ownAccount], true))
        ->reject(fn (RoutingRoute $route): bool => str_starts_with($route->uri(), 'settings/') || str_starts_with($route->uri(), 'user/two-factor') || str_starts_with($route->uri(), 'user/confirmed-two-factor'))
        ->reject(fn (RoutingRoute $route): bool => collect($route->gatherMiddleware())->contains(fn ($name): bool => is_string($name) && str_starts_with($name, 'can:')))
        ->map(fn (RoutingRoute $route): string => $route->uri())
        ->values()->all();

    expect($unprotected)->toBe([]);

    foreach (Route::getRoutes()->getRoutes() as $route) {
        if (! in_array($route->uri(), $public, true)) {
            expect(implode(' ', array_filter($route->gatherMiddleware(), is_string(...))))->toContain('auth');
        }
    }
});

it('has no public registration and no account deletion', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', ['name' => 'X', 'email' => 'x@example.com', 'password' => 'password', 'password_confirmation' => 'password'])->assertNotFound();

    $user = userWithRole(Role::Staff);
    $this->actingAs($user)->delete('/settings/profile')->assertMethodNotAllowed();

    expect(User::query()->count())->toBe(1);
});
