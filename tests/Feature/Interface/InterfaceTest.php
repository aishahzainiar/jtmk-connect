<?php

use App\Enums\Role;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;

it('has the same text keys in both languages', function (string $file) {
    $keys = fn (string $locale): array => collect(Arr::dot(require lang_path("{$locale}/{$file}.php")))->keys()->sort()->values()->all();

    expect($keys('ms'))->toBe($keys('en'));
})->with(['ui', 'account', 'auth', 'passwords']);

it('defines every fixed text key used in the interface', function () {
    $messages = Arr::dot([...require lang_path('ms/ui.php'), 'account' => require lang_path('ms/account.php')]);
    $missing = [];

    foreach (File::allFiles(resource_path('js')) as $file) {
        preg_match_all('/\bt\(\s*[\'"]([a-z_]+(?:\.[A-Za-z0-9_-]+)+)[\'"]/', $file->getContents(), $matches);
        $missing = [...$missing, ...array_diff($matches[1], array_keys($messages))];
    }

    expect($missing)->toBe([]);
});

it('uses Malay by default and remembers English', function () {
    $this->get(route('login'))->assertSee('<html lang="ms">', false);

    $this->from(route('login'))->post(route('locale.update'), ['locale' => 'en'])->assertRedirect(route('login'))->assertCookie('locale', 'en', false);
    $this->withUnencryptedCookie('locale', 'en')->get(route('login'))->assertSee('<html lang="en">', false);

    $this->post(route('locale.update'), ['locale' => 'xx'])->assertSessionHasErrors('locale');
});

it('tells browsers not to keep pages and limits what may run', function () {
    Vite::useHotFile(storage_path('no-dev-server'));

    $response = $this->actingAs(userWithRole(Role::Staff))->get(route('dashboard'));

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('X-Frame-Options'))->toBe('DENY')
        ->and($response->headers->get('Content-Security-Policy'))->toContain("script-src 'self' 'nonce-");
});

it('shares only the listed details of the signed-in user', function () {
    $this->actingAs(userWithRole(Role::Staff))->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->has('auth.user', fn (Assert $user) => $user->hasAll(['name', 'email', 'role', 'permissions'])));
});

it('shows a friendly page for a missing address', function () {
    $this->get('/tiada-halaman-ini')->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('error')->where('status', 404));
});
