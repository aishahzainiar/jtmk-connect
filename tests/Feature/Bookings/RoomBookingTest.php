<?php

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Carbon::setTestNow('2026-11-16 07:00:00');
    $this->owner = userWithRole(Role::SuperAdmin);
    $this->admin = userWithRole(Role::Admin);
    $this->user = userWithRole(Role::Staff);
    $this->room = Room::query()->where('type', 'lab')->orderBy('sort_order')->firstOrFail();
});

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function bookingForm(array $changes = []): array
{
    return ['room_id' => test()->room->id, 'date' => WORKING_DAY, 'start_hour' => 8, 'end_hour' => 10, 'purpose' => 'Kelas DFP40203', ...$changes];
}

function typesOf(User $user): array
{
    return UserNotification::query()->where('user_id', $user->id)->pluck('type')->all();
}

it('has a meeting room besides the laboratories and lecture rooms', function () {
    expect(Room::query()->where('type', 'meeting')->count())->toBe(1);
});

it('shows every user the timetable of a room for a week', function () {
    $this->actingAs($this->owner)->post(route('bookings.store'), bookingForm())->assertSessionHasNoErrors();

    $this->actingAs($this->user)->get(route('bookings.index', ['room' => $this->room->id, 'week' => WORKING_DAY]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('bookings/index')
            ->where('room', $this->room->id)->where('week', '2026-11-16')
            ->where('days', ['2026-11-16', '2026-11-17', '2026-11-18', '2026-11-19', '2026-11-20'])
            ->where('hours', ['opens' => 8, 'closes' => 18])
            ->has('bookings', 1)
            ->where('bookings.0.purpose', 'Kelas DFP40203')->where('bookings.0.requester', $this->owner->name)
            ->where('bookings.0.status', 'approved')
            ->where('bookings.0.can', ['update' => false, 'approve' => false, 'delete' => false])
            ->where('can', ['manage' => false, 'decide' => false])
            ->where('waiting', [])->where('approvers', null));
});

it('lets a super admin add a booking that is approved at once', function () {
    $this->actingAs($this->owner)->post(route('bookings.store'), bookingForm())->assertSessionHasNoErrors();

    $booking = RoomBooking::query()->sole();
    expect($booking->status)->toBe(BookingStatus::Approved)->and($booking->decided_by)->toBe($this->owner->id)
        ->and(UserNotification::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('event', 'booking_created')->count())->toBe(1);
});

it('lets every user apply for a free slot, which waits for approval', function () {
    $this->actingAs($this->user)->post(route('bookings.store'), bookingForm())->assertSessionHasNoErrors();

    $booking = RoomBooking::query()->sole();
    expect($booking->status)->toBe(BookingStatus::Pending)->and($booking->requested_by)->toBe($this->user->id)
        ->and(typesOf($this->owner))->toBe([UserNotification::BOOKING_WAITING])
        ->and(typesOf($this->admin))->toBe([]);
});

it('refuses a slot that is taken, outside 8:00 to 18:00, or in the past', function () {
    $this->actingAs($this->user)->post(route('bookings.store'), bookingForm())->assertSessionHasNoErrors();

    $this->post(route('bookings.store'), bookingForm(['start_hour' => 9, 'end_hour' => 11]))->assertSessionHasErrors('start_hour');
    $this->post(route('bookings.store'), bookingForm(['start_hour' => 7]))->assertSessionHasErrors('start_hour');
    $this->post(route('bookings.store'), bookingForm(['start_hour' => 17, 'end_hour' => 19]))->assertSessionHasErrors('end_hour');
    $this->post(route('bookings.store'), bookingForm(['start_hour' => 12, 'end_hour' => 12]))->assertSessionHasErrors('end_hour');
    $this->post(route('bookings.store'), bookingForm(['date' => '2026-11-13']))->assertSessionHasErrors('date');
    // Next to it, and in another room, is free.
    $this->post(route('bookings.store'), bookingForm(['start_hour' => 10, 'end_hour' => 12]))->assertSessionHasNoErrors();
    $this->post(route('bookings.store'), bookingForm(['room_id' => Room::query()->where('type', 'meeting')->value('id')]))->assertSessionHasNoErrors();

    expect(RoomBooking::query()->count())->toBe(3);
});

it('lets super admins and appointed users approve or refuse, and tells the applicant', function () {
    $this->actingAs($this->user)->post(route('bookings.store'), bookingForm());
    $first = RoomBooking::query()->sole();

    $this->actingAs($this->admin)->patch(route('bookings.approve', $first))->assertForbidden();
    $this->actingAs($this->owner)->put(route('bookings.approvers'), ['users' => [$this->admin->id]])->assertSessionHasNoErrors();

    $this->actingAs($this->admin)->get(route('bookings.index'))
        ->assertInertia(fn (Assert $page) => $page->where('can', ['manage' => false, 'decide' => true])->has('waiting', 1));
    $this->patch(route('bookings.approve', $first))->assertSessionHasNoErrors();
    expect($first->refresh()->status)->toBe(BookingStatus::Approved)
        ->and(typesOf($this->user))->toBe([UserNotification::BOOKING_APPROVED])
        ->and(typesOf($this->owner))->toBe([]);

    // Approved bookings are changed and deleted by a Super Admin only.
    $this->delete(route('bookings.destroy', $first))->assertForbidden();

    $this->actingAs($this->user)->post(route('bookings.store'), bookingForm(['start_hour' => 14, 'end_hour' => 16]));
    $second = RoomBooking::query()->where('start_hour', 14)->sole();
    $this->actingAs($this->owner)->delete(route('bookings.destroy', $second))->assertSessionHasNoErrors();

    expect(RoomBooking::query()->whereKey($second->id)->exists())->toBeFalse()
        ->and(typesOf($this->user))->toBe([UserNotification::BOOKING_APPROVED, UserNotification::BOOKING_REFUSED]);
});

it('lets applicants withdraw their own application but not change it', function () {
    $this->actingAs($this->user)->post(route('bookings.store'), bookingForm());
    $booking = RoomBooking::query()->sole();

    $this->put(route('bookings.update', $booking), bookingForm(['purpose' => 'Lain']))->assertForbidden();
    $this->actingAs($this->admin)->delete(route('bookings.destroy', $booking))->assertForbidden();

    $this->actingAs($this->user)->delete(route('bookings.destroy', $booking))->assertSessionHasNoErrors();
    expect(RoomBooking::query()->count())->toBe(0)
        ->and(UserNotification::query()->count())->toBe(0);
});

it('lets a super admin change any booking to a free slot', function () {
    $this->actingAs($this->owner)->post(route('bookings.store'), bookingForm());
    $this->post(route('bookings.store'), bookingForm(['start_hour' => 10, 'end_hour' => 12, 'purpose' => 'Mesyuarat']));
    $booking = RoomBooking::query()->where('start_hour', 8)->sole();

    $this->put(route('bookings.update', $booking), bookingForm(['end_hour' => 11]))->assertSessionHasErrors('start_hour');
    $this->put(route('bookings.update', $booking), bookingForm(['start_hour' => 8, 'end_hour' => 10, 'purpose' => 'Kelas baharu']))->assertSessionHasNoErrors();

    expect($booking->refresh()->purpose)->toBe('Kelas baharu')
        ->and(AuditLog::query()->where('event', 'booking_updated')->count())->toBe(1);
});

it('lets only super admins appoint approvers', function () {
    $this->actingAs($this->admin)->put(route('bookings.approvers'), ['users' => [$this->admin->id]])->assertForbidden();

    $this->actingAs($this->owner)->get(route('bookings.index'))
        ->assertInertia(fn (Assert $page) => $page->where('can', ['manage' => true, 'decide' => true])
            ->where('approvers.chosen', [])
            ->where('approvers.users', fn ($users) => collect($users)->pluck('id')->contains($this->admin->id)
                && ! collect($users)->pluck('id')->contains($this->owner->id)));
});

it('opens the timetable of the booking from a notification', function () {
    $this->actingAs($this->user)->post(route('bookings.store'), bookingForm());
    $item = UserNotification::query()->where('user_id', $this->owner->id)->sole();

    $this->actingAs($this->owner)->post(route('notifications.open', $item))
        ->assertRedirect(route('bookings.index', ['room' => $this->room->id, 'week' => '2026-11-16']));
});
