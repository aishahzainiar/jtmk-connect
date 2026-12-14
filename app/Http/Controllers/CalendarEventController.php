<?php

namespace App\Http\Controllers;

use App\Enums\AuditEvent;
use App\Http\Requests\Calendar\CalendarEventRequest;
use App\Models\CalendarEvent;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/** The calendar itself is shown by InformationController. */
class CalendarEventController extends Controller
{
    public function store(CalendarEventRequest $request): RedirectResponse
    {
        $event = DB::transaction(function () use ($request): CalendarEvent {
            $event = CalendarEvent::query()->create([...$request->details(), 'created_by' => $request->user()?->id]);
            Audit::record(AuditEvent::EventCreated, $event, new: $this->snapshot($event));

            return $event;
        });

        return $this->saved($event, 'ui.calendar.created');
    }

    public function update(CalendarEventRequest $request, CalendarEvent $event): RedirectResponse
    {
        DB::transaction(function () use ($request, $event): void {
            $before = $this->snapshot($event);
            $event->update($request->details());
            $after = $this->snapshot($event);
            $changed = array_keys(array_filter($after, fn (?string $value, string $field): bool => $value !== $before[$field], ARRAY_FILTER_USE_BOTH));

            if ($changed !== []) {
                Audit::record(AuditEvent::EventUpdated, $event, Arr::only($before, $changed), Arr::only($after, $changed));
            }
        });

        return $this->saved($event, 'ui.calendar.updated');
    }

    public function destroy(CalendarEvent $event): RedirectResponse
    {
        DB::transaction(function () use ($event): void {
            $event->delete();
            Audit::record(AuditEvent::EventDeleted, $event);
        });

        return $this->saved($event, 'ui.calendar.deleted');
    }

    /**
     * @return array<string, string|null>
     */
    private function snapshot(CalendarEvent $event): array
    {
        return [
            'event_title' => $event->title,
            'event_type' => $event->type,
            'event_start' => $event->start_at->format($event->is_all_day ? 'Y-m-d' : 'Y-m-d H:i'),
            'event_end' => $event->end_at->format($event->endTime() === null ? 'Y-m-d' : 'Y-m-d H:i'),
            'event_location' => $event->location,
            'event_description' => $event->description,
            'event_visibility' => $event->visibility->value,
        ];
    }

    private function saved(CalendarEvent $event, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __($message, ['title' => $event->title])]);

        return back(fallback: route('calendar.index'));
    }
}
