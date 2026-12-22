<?php

namespace App\Http\Controllers;

use App\Enums\AuditEvent;
use App\Enums\BookingStatus;
use App\Http\Requests\Bookings\BookingRequest;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use App\Policies\RoomBookingPolicy;
use App\Services\Notifier;
use App\Support\Audit;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** The timetable of every laboratory, lecture room and meeting room, one week at a time. */
class RoomBookingController extends Controller
{
    public function __construct(private readonly Notifier $notifier) {}

    public function index(Request $request, Settings $settings): Response
    {
        $filters = $request->validate([
            'room' => ['nullable', 'integer'],
            'week' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $user = $this->user($request);
        $rooms = Room::query()->orderByRaw("case type when 'lab' then 1 when 'lecture' then 2 else 3 end")->orderBy('sort_order')->orderBy('id')->get();
        $room = $rooms->firstWhere('id', (int) ($filters['room'] ?? 0)) ?? $rooms->first();
        $monday = CarbonImmutable::parse($filters['week'] ?? 'today')->startOfWeek();
        $workingDays = array_map(intval(...), (array) $settings->get('working_days'));
        $days = collect(range(0, 6))->map(fn (int $offset): CarbonImmutable => $monday->addDays($offset))
            ->filter(fn (CarbonImmutable $day): bool => in_array($day->dayOfWeekIso, $workingDays, true))->values();

        $bookings = $room === null ? collect() : RoomBooking::query()->with('requester:id,name')
            ->where('room_id', $room->id)->whereBetween('date', [$monday->toDateString(), $monday->addDays(6)->toDateString()])
            ->orderBy('date')->orderBy('start_hour')->get();

        $canDecide = $user->can('decide', RoomBooking::class);
        $canManage = $user->can('manage', RoomBooking::class);

        return Inertia::render('bookings/index', [
            'rooms' => $rooms->map(fn (Room $item): array => ['id' => $item->id, 'name' => $item->name, 'type' => $item->type]),
            'room' => $room?->id,
            'week' => $monday->toDateString(),
            'today' => today()->toDateString(),
            'days' => $days->map(fn (CarbonImmutable $day): string => $day->toDateString()),
            'hours' => ['opens' => RoomBooking::OPENS, 'closes' => RoomBooking::CLOSES],
            'bookings' => $bookings->map(fn (RoomBooking $booking): array => $this->summary($booking, $user)),
            // Applications in every room that this user can approve.
            'waiting' => $canDecide ? RoomBooking::query()->with(['room:id,name', 'requester:id,name'])
                ->where('status', BookingStatus::Pending)->orderBy('date')->orderBy('start_hour')->get()
                ->map(fn (RoomBooking $booking): array => [...$this->summary($booking, $user), 'room' => $booking->room->name, 'room_id' => $booking->room_id]) : [],
            'can' => ['manage' => $canManage, 'decide' => $canDecide],
            // Super Admins choose who else approves.
            'approvers' => $canManage ? [
                'chosen' => RoomBookingPolicy::approverIds(),
                'users' => User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])
                    ->reject(fn (User $item): bool => $item->can('manage', RoomBooking::class))
                    ->map(fn (User $item): array => ['id' => $item->id, 'name' => $item->name])->values(),
            ] : null,
        ]);
    }

    /** An application waits for approval. A booking by a Super Admin is approved at once. */
    public function store(BookingRequest $request): RedirectResponse
    {
        $user = $this->user($request);
        $isApproved = $user->can('manage', RoomBooking::class);

        $booking = DB::transaction(function () use ($request, $user, $isApproved): RoomBooking {
            $this->lockRoom($request);

            $booking = new RoomBooking($request->validated());
            $booking->status = $isApproved ? BookingStatus::Approved : BookingStatus::Pending;
            $booking->requested_by = $user->id;
            $booking->decided_by = $isApproved ? $user->id : null;
            $booking->decided_at = $isApproved ? now() : null;
            $booking->save();

            Audit::record(AuditEvent::BookingCreated, $booking, new: ['booking_purpose' => $booking->purpose, 'booking_status' => $booking->status->value]);

            if (! $isApproved) {
                $this->notifier->bookingWaiting($booking);
            }

            return $booking;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __($isApproved ? 'ui.bookings.added' : 'ui.bookings.applied', ['name' => $booking->label()])]);

        return back(fallback: route('bookings.index'));
    }

    public function update(BookingRequest $request, RoomBooking $booking): RedirectResponse
    {
        DB::transaction(function () use ($request, $booking): void {
            $this->lockRoom($request, $booking->id);

            $before = $booking->label().': '.$booking->purpose;
            $booking->update($request->validated());
            $after = $booking->unsetRelation('room')->label().': '.$booking->purpose;

            if ($before !== $after) {
                Audit::record(AuditEvent::BookingUpdated, $booking, ['booking' => $before], ['booking' => $after]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('ui.bookings.updated')]);

        return back(fallback: route('bookings.index'));
    }

    public function approve(Request $request, RoomBooking $booking): RedirectResponse
    {
        DB::transaction(function () use ($request, $booking): void {
            $booking->status = BookingStatus::Approved;
            $booking->decided_by = $this->user($request)->id;
            $booking->decided_at = now();
            $booking->save();

            Audit::record(AuditEvent::BookingApproved, $booking);
            $this->notifier->bookingApproved($booking);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('ui.bookings.approved')]);

        return back(fallback: route('bookings.index'));
    }

    /** Refuses an application, takes back one's own, or deletes a booking. */
    public function destroy(Request $request, RoomBooking $booking): RedirectResponse
    {
        $user = $this->user($request);
        $wasPending = $booking->status === BookingStatus::Pending;

        DB::transaction(function () use ($booking, $user, $wasPending): void {
            Audit::record(AuditEvent::BookingDeleted, $booking, ['booking' => $booking->label().': '.$booking->purpose]);
            $booking->delete();
            // Nobody is told that they took back their own application.
            $this->notifier->bookingDeleted($booking, $wasPending && $booking->requested_by !== $user->id);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __($wasPending && $booking->requested_by !== $user->id ? 'ui.bookings.refused' : 'ui.bookings.deleted')]);

        return back(fallback: route('bookings.index'));
    }

    /** Super Admins appoint the other people who approve applications. */
    public function approvers(Request $request, Settings $settings): RedirectResponse
    {
        $ids = $request->validate([
            'users' => ['array'],
            'users.*' => ['integer', 'distinct', Rule::exists(User::class, 'id')->where('is_active', true)->whereNull('deleted_at')],
        ])['users'] ?? [];

        $old = User::query()->whereKey(RoomBookingPolicy::approverIds())->orderBy('name')->pluck('name')->implode(', ');
        $settings->set('booking_approver_ids', array_values(array_map(intval(...), $ids)), $this->user($request)->id);
        $new = User::query()->whereKey($ids)->orderBy('name')->pluck('name')->implode(', ');

        if ($old !== $new) {
            Audit::record(AuditEvent::SettingsUpdated, old: ['booking_approvers' => $old], new: ['booking_approvers' => $new]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('ui.bookings.approvers_saved')]);

        return back(fallback: route('bookings.index'));
    }

    /**
     * Two people who ask for the same free slot at the same moment: the second one waits here and is refused.
     */
    private function lockRoom(BookingRequest $request, ?int $except = null): void
    {
        Room::query()->whereKey($request->integer('room_id'))->lockForUpdate()->first();

        if ($request->isTaken($except)) {
            throw ValidationException::withMessages(['start_hour' => __('ui.bookings.taken')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(RoomBooking $booking, User $user): array
    {
        return [
            'id' => $booking->id,
            'date' => $booking->date->toDateString(),
            'start_hour' => $booking->start_hour,
            'end_hour' => $booking->end_hour,
            'purpose' => $booking->purpose,
            'status' => $booking->status->value,
            'requester' => $booking->requester?->name,
            'is_mine' => $booking->requested_by === $user->id,
            'can' => [
                'update' => $user->can('update', $booking),
                'approve' => $user->can('approve', $booking),
                'delete' => $user->can('delete', $booking),
            ],
        ];
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
