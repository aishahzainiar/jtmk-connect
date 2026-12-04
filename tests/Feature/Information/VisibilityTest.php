<?php

use App\Enums\PublicationStatus;
use App\Enums\Role;
use App\Enums\Visibility;
use App\Models\CalendarEvent;
use App\Models\Contact;
use App\Models\Document;
use App\Models\InfoArticle;
use App\Models\InfoCategory;
use App\Models\Notice;

beforeEach(function () {
    $category = InfoCategory::query()->firstOrFail()->id;

    foreach (Visibility::cases() as $visibility) {
        $name = "TAHAP {$visibility->value}";
        $slug = $visibility->value;

        Document::query()->create(['title' => "Dokumen {$name}", 'original_name' => 'a.pdf', 'stored_path' => $slug, 'mime_type' => 'application/pdf', 'size_bytes' => 1, 'visibility' => $visibility]);
        InfoArticle::query()->create(['info_category_id' => $category, 'title' => "Artikel {$name}", 'slug' => $slug, 'body' => 'Isi', 'visibility' => $visibility, 'status' => PublicationStatus::Published]);
        Contact::query()->create(['name' => "Hubungan {$name}", 'visibility' => $visibility]);
        Notice::query()->create(['title' => "Notis {$name}", 'description' => 'Isi', 'category' => 'department', 'visibility' => $visibility, 'status' => PublicationStatus::Published, 'publish_at' => now()->subDay()]);
        CalendarEvent::query()->create(['title' => "Acara {$name}", 'type' => 'meeting', 'start_at' => now()->addHour(), 'end_at' => now()->addHours(2), 'visibility' => $visibility]);
    }
});

it('sends each role only what it may see', function (Role $role, array $visible, array $hidden) {
    $this->actingAs(userWithRole($role));

    foreach (['dashboard', 'info.index', 'notices.index', 'calendar.index'] as $route) {
        $response = $this->get(route($route))->assertOk();

        foreach ($visible as $level) {
            $response->assertSee("TAHAP {$level}");
        }
        foreach ($hidden as $level) {
            $response->assertDontSee("TAHAP {$level}");
        }
    }
})->with([
    'staff' => [Role::Staff, ['all_staff'], ['admin_only', 'super_admin_only']],
    'admin' => [Role::Admin, ['all_staff', 'admin_only'], ['super_admin_only']],
    'super admin' => [Role::SuperAdmin, ['all_staff', 'admin_only', 'super_admin_only'], []],
]);

it('never shows staff a draft, scheduled or expired notice', function () {
    $notice = ['description' => 'Isi', 'category' => 'department', 'visibility' => Visibility::AllStaff];
    Notice::query()->create([...$notice, 'title' => 'NOTIS DRAF', 'status' => PublicationStatus::Draft]);
    Notice::query()->create([...$notice, 'title' => 'NOTIS AKAN DATANG', 'status' => PublicationStatus::Published, 'publish_at' => now()->addDay()]);
    Notice::query()->create([...$notice, 'title' => 'NOTIS TAMAT', 'status' => PublicationStatus::Published, 'publish_at' => now()->subDays(3), 'expires_at' => now()->subDay()]);

    $this->actingAs(userWithRole(Role::Staff))->get(route('notices.index', ['status' => 'draft']))
        ->assertOk()->assertDontSee(['NOTIS DRAF', 'NOTIS AKAN DATANG', 'NOTIS TAMAT']);
});
