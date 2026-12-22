<?php

namespace App\Http\Controllers;

use App\Enums\AuditEvent;
use App\Enums\EmploymentStatus;
use App\Http\Requests\RoomRequest;
use App\Models\Room;
use App\Models\Staff;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** The facilities page. Everyone reads it, and administrators keep the details up to date. */
class RoomController extends Controller
{
    public function index(Request $request): Response
    {
        $isManager = $request->user()?->can('info.manage') ?? false;

        return Inertia::render('facilities', [
            // The meeting room is only booked, in RoomBookingController.
            'rooms' => Room::query()->whereIn('type', ['lab', 'lecture'])
                ->with(['supervisor.photo' => fn ($q) => $q->select(['staff_id', 'updated_at'])])
                ->orderBy('sort_order')->orderBy('id')->get()
                ->map(fn (Room $room): array => [
                    'id' => $room->id,
                    'type' => $room->type,
                    'name' => $room->name,
                    'location' => $room->location,
                    'capacity' => $room->capacity,
                    'description' => $room->description,
                    'equipment' => $room->equipment,
                    'supervisor' => $this->supervisor($room->supervisor),
                ]),
            // Who can be chosen as supervisor, or null for people who cannot change a room.
            'staff' => $isManager ? Staff::query()->active()->orderBy('full_name')->get()
                ->map(fn (Staff $staff): array => ['id' => $staff->id, 'name' => $staff->full_name]) : null,
        ]);
    }

    public function update(RoomRequest $request, Room $room): RedirectResponse
    {
        DB::transaction(function () use ($request, $room): void {
            $before = $this->snapshot($room);
            $room->update($request->validated());
            $after = $this->snapshot($room->unsetRelation('supervisor'));
            $changed = array_keys(array_filter($after, fn (?string $value, string $field): bool => $value !== $before[$field], ARRAY_FILTER_USE_BOTH));

            if ($changed !== []) {
                Audit::record(AuditEvent::RoomUpdated, $room, Arr::only($before, $changed), Arr::only($after, $changed));
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('ui.facilities.updated', ['name' => $room->name])]);

        return back(fallback: route('facilities'));
    }

    /**
     * People who left are not shown any more.
     *
     * @return array<string, mixed>|null
     */
    private function supervisor(?Staff $staff): ?array
    {
        return $staff?->employment_status !== EmploymentStatus::Active ? null : [
            'id' => $staff->id,
            'name' => $staff->full_name,
            'position' => $staff->position ?? $staff->designation,
            'photo' => $staff->photoUrl(),
        ];
    }

    /**
     * @return array<string, string|null>
     */
    private function snapshot(Room $room): array
    {
        return [
            'room_name' => $room->name,
            'room_location' => $room->location,
            'room_capacity' => $room->capacity === null ? null : (string) $room->capacity,
            'room_description' => $room->description,
            'room_equipment' => $room->equipment,
            'room_supervisor' => $room->supervisor?->full_name,
        ];
    }
}
