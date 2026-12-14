<?php

namespace App\Http\Requests\Calendar;

use App\Enums\Visibility;
use App\Models\CalendarEvent;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** For a new event and for changing one. The permission is checked by the route. */
class CalendarEventRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // Most events last one day, so the end date may be left empty.
        if (! $this->filled('end_date')) {
            $this->merge(['end_date' => $this->input('start_date')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return [
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'type' => ['required', Rule::in(CalendarEvent::TYPES)],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            // Without a start time, the event lasts all day.
            'start_time' => ['nullable', 'required_with:end_time', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', Rule::when($this->input('start_date') === $this->input('end_date'), ['after:start_time'])],
            'location' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'visibility' => ['required', Rule::enum(Visibility::class)->only(Visibility::allowedFor($user))],
        ];
    }

    /**
     * The same names as on the form.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return array_map(Str::lower(...), [
            'title' => __('ui.calendar.title'),
            'type' => __('ui.calendar.type_label'),
            'start_date' => __('ui.calendar.start_date'),
            'end_date' => __('ui.calendar.end_date'),
            'start_time' => __('ui.calendar.start_time'),
            'end_time' => __('ui.calendar.end_time'),
            'location' => __('ui.calendar.location'),
            'description' => __('ui.calendar.description'),
            'visibility' => __('ui.calendar.visibility'),
        ]);
    }

    /**
     * The values as the calendar_events table stores them.
     *
     * @return array<string, mixed>
     */
    public function details(): array
    {
        $start = CarbonImmutable::parse($this->validated('start_date').' '.$this->validated('start_time'));
        $endDate = CarbonImmutable::parse($this->validated('end_date'));
        $endTime = $this->validated('end_time');

        return [
            ...$this->safe(['title', 'type', 'location', 'description', 'visibility']),
            'start_at' => $start,
            // An event without an end time lasts until the end of the day.
            'end_at' => $endTime === null ? $endDate->setTime(23, 59, 59) : $endDate->setTimeFromTimeString($endTime),
            'is_all_day' => $this->validated('start_time') === null,
        ];
    }
}
