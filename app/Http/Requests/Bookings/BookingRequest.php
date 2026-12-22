<?php

namespace App\Http\Requests\Bookings;

use App\Models\Room;
use App\Models\RoomBooking;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** A new application or booking, or a change by a Super Admin. The slot must be free. */
class BookingRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'room_id' => ['required', 'integer', Rule::exists(Room::class, 'id')],
            // Only a Super Admin records a booking that has already happened.
            'date' => ['required', 'date_format:Y-m-d', ...($this->user()?->can('manage', RoomBooking::class) ? [] : ['after_or_equal:today'])],
            'start_hour' => ['required', 'integer', 'min:'.RoomBooking::OPENS, 'max:'.(RoomBooking::CLOSES - 1)],
            'end_hour' => ['required', 'integer', 'gt:start_hour', 'max:'.RoomBooking::CLOSES],
            'purpose' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var RoomBooking|null $booking */
            $booking = $this->route('booking');

            if ($this->isTaken($booking?->id)) {
                $validator->errors()->add('start_hour', __('ui.bookings.taken'));
            }
        }];
    }

    /** The controller asks again inside its transaction, while the room is locked. */
    public function isTaken(?int $except = null): bool
    {
        return RoomBooking::overlapping($this->integer('room_id'), $this->string('date')->toString(), $this->integer('start_hour'), $this->integer('end_hour'), $except)->exists();
    }
}
