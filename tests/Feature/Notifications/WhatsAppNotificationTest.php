<?php

use App\Enums\Role;
use App\Models\AttendanceRecord;
use App\Models\Staff;
use App\Models\User;
use App\Services\WhatsApp;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['services.whatsapp.driver' => 'fonnte', 'services.whatsapp.token' => 'test-token']);
    Http::fake(['api.fonnte.com/*' => Http::response(['status' => true])]);

    $this->owner = userWithRole(Role::SuperAdmin);
    $this->owner->forceFill(['staff_id' => Staff::factory()->create(['phone' => '012-345 6789'])->id])->save();
    $this->user = userWithRole(Role::Staff);
    $this->user->forceFill(['staff_id' => Staff::factory()->create(['full_name' => 'STAF AHLI'])->id])->save();
});

/** Each call starts afresh, so the same record may be added again. */
function addRecord(User $user): void
{
    AttendanceRecord::query()->forceDelete();
    test()->actingAs($user)->post(route('attendance.store'), [
        'category' => 'KL', 'start_date' => WORKING_DAY, 'end_date' => '', 'start_time' => '', 'end_time' => '', 'details' => 'Kursus Laravel',
    ])->assertSessionHasNoErrors();
}

it('sends every new notification to the WhatsApp of the people who receive it', function () {
    addRecord($this->user);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.fonnte.com/send'
        && $request->header('Authorization') === ['test-token']
        && $request['target'] === '60123456789'
        && str_contains($request['message'], __('ui.notifications.type.attendance_waiting'))
        && str_contains($request['message'], 'STAF AHLI')
        && str_contains($request['message'], route('notifications.index')));
});

it('sends nothing to a user who turned it off, has no phone number, or when no gateway is set up', function () {
    $this->owner->forceFill(['whatsapp_notifications' => false])->save();
    addRecord($this->user);
    Http::assertNothingSent();

    $this->owner->forceFill(['whatsapp_notifications' => true])->save();
    $this->owner->staff->update(['phone' => null]);
    addRecord($this->user);
    Http::assertNothingSent();

    $this->owner->staff->update(['phone' => '0123456789']);
    config(['services.whatsapp.token' => null]);
    addRecord($this->user);
    Http::assertNothingSent();
});

it('lets users turn WhatsApp notifications off and on in their profile', function () {
    $this->actingAs($this->owner)->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('whatsapp', ['enabled' => true, 'phone' => '012-345 6789']));

    $form = ['name' => $this->owner->name, 'email' => $this->owner->email];
    $this->patch(route('profile.update'), $form)->assertSessionHasNoErrors();
    expect($this->owner->refresh()->whatsapp_notifications)->toBeTrue();

    $this->patch(route('profile.update'), [...$form, 'whatsapp_notifications' => '0'])->assertSessionHasNoErrors();
    expect($this->owner->refresh()->whatsapp_notifications)->toBeFalse();

    $this->patch(route('profile.update'), [...$form, 'whatsapp_notifications' => '1'])->assertSessionHasNoErrors();
    expect($this->owner->refresh()->whatsapp_notifications)->toBeTrue();
});

it('writes Malaysian phone numbers in international form', function (?string $phone, ?string $expected) {
    expect(WhatsApp::normalise($phone))->toBe($expected);
})->with([
    ['012-345 6789', '60123456789'],
    ['+60 11-2345 6789', '601123456789'],
    ['0060123456789', '60123456789'],
    ['123456789', '60123456789'],
    ['', null],
    [null, null],
    ['123', null],
]);
