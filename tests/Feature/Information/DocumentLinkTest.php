<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\DocumentLink;
use Inertia\Testing\AssertableInertia as Assert;

// The sample links of the migration are left out, so each test sees only its own.
beforeEach(fn () => DocumentLink::query()->forceDelete());

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function linkForm(array $changes = []): array
{
    return ['title' => 'Borang kursus', 'url' => 'https://drive.google.com/drive/folders/abc?usp=sharing', 'description' => '', 'visibility' => 'all_staff', ...$changes];
}

it('lets administrators add, change and delete links that staff open', function (Role $role) {
    $manager = userWithRole($role);
    $staff = userWithRole(Role::Staff);

    $this->actingAs($manager)->post(route('links.store'), linkForm())->assertSessionHasNoErrors();
    $link = DocumentLink::query()->sole();
    $this->actingAs($staff)->get(route('links.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('links/index')
        ->where('links.0.title', 'Borang kursus')->where('links.0.source', 'google_drive')->where('visibilities', null));

    $this->actingAs($manager)->put(route('links.update', $link), linkForm(['title' => 'Borang baharu']))->assertSessionHasNoErrors();
    expect($link->refresh()->title)->toBe('Borang baharu')
        ->and(AuditLog::query()->where('event', 'link_updated')->sole()->attribute_changes->get('attributes'))->toBe(['link_title' => 'Borang baharu']);

    $this->actingAs($manager)->delete(route('links.destroy', $link))->assertSessionHasNoErrors();
    $this->actingAs($staff)->get(route('links.index'))->assertInertia(fn (Assert $page) => $page->has('links', 0));
})->with([Role::Admin, Role::SuperAdmin]);

it('does not let staff manage links', function () {
    $link = DocumentLink::query()->create(linkForm());
    $this->actingAs(userWithRole(Role::Staff));

    $this->post(route('links.store'), linkForm())->assertForbidden();
    $this->put(route('links.update', $link), linkForm())->assertForbidden();
    $this->delete(route('links.destroy', $link))->assertForbidden();
});

it('never sends a restricted link to people below its level', function () {
    DocumentLink::query()->create(linkForm(['title' => 'RAHSIA ADMIN', 'visibility' => 'admin_only']));
    $top = DocumentLink::query()->create(linkForm(['title' => 'RAHSIA SUPER', 'visibility' => 'super_admin_only']));

    $this->actingAs(userWithRole(Role::Staff))->get(route('links.index'))->assertDontSee('RAHSIA');
    $this->actingAs(userWithRole(Role::Admin))->get(route('links.index'))->assertSee('RAHSIA ADMIN')->assertDontSee('RAHSIA SUPER');
    $this->put(route('links.update', $top), linkForm())->assertForbidden();
    $this->post(route('links.store'), linkForm(['visibility' => 'super_admin_only']))->assertSessionHasErrors('visibility');
});

it('only accepts safe addresses', function (string $url) {
    $this->actingAs(userWithRole(Role::Admin))->post(route('links.store'), linkForm(['url' => $url]))->assertSessionHasErrors('url');
})->with(['', 'bukan pautan', 'http://example.com/a', 'javascript:alert(1)', 'file:///C:/a.docx', 'data:text/html,x']);

it('knows where a document is kept', function (string $url, string $source) {
    expect((new DocumentLink(['url' => $url]))->source())->toBe($source);
})->with([
    ['https://1drv.ms/f/s!abc', 'onedrive'],
    ['https://politeknik-my.sharepoint.com/:f:/g/personal/x', 'onedrive'],
    ['https://docs.google.com/spreadsheets/d/x', 'google_drive'],
    ['https://www.dropbox.com/s/x', 'dropbox'],
    ['https://notgoogle.com/x', 'other'],
    ['https://google.com.example.org/x', 'other'],
]);

it('finds links by title and notes', function () {
    DocumentLink::query()->create(linkForm(['description' => 'Latihan industri']));
    DocumentLink::query()->create(linkForm(['title' => 'Jadual waktu']));

    $this->actingAs(userWithRole(Role::Staff))->get(route('links.index', ['search' => 'industri']))
        ->assertInertia(fn (Assert $page) => $page->has('links', 1)->where('links.0.title', 'Borang kursus'));
});
