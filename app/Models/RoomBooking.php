<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One use of a laboratory, lecture room or meeting room, in whole hours between 8:00 and 18:00.
 *
 * @property int $id
 * @property int $room_id
 * @property CarbonImmutable $date
 * @property int $start_hour
 * @property int $end_hour
 * @property string $purpose
 * @property BookingStatus $status
 * @property int|null $requested_by
 * @property int|null $decided_by
 * @property CarbonImmutable|null $decided_at
 * @property-read Room $room
 * @property-read User|null $requester
 * @property-read User|null $decider
 */
#[Fillable(['room_id', 'date', 'start_hour', 'end_hour', 'purpose'])]
class RoomBooking extends Model
{
    /** The first hour that can be booked. */
    public const int OPENS = 8;

    /** The hour at which the last booking must end. */
    public const int CLOSES = 18;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'start_hour' => 'integer',
            'end_hour' => 'integer',
            'status' => BookingStatus::class,
            'decided_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Room, $this> */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** @return BelongsTo<User, $this> */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * Bookings of the same room that share at least one hour with the given one.
     *
     * @return Builder<self>
     */
    public static function overlapping(int $roomId, string $date, int $startHour, int $endHour, ?int $except = null): Builder
    {
        return self::query()->where('room_id', $roomId)->whereDate('date', $date)
            ->where('start_hour', '<', $endHour)->where('end_hour', '>', $startHour)
            ->when($except, fn (Builder $query, int $id) => $query->whereKeyNot($id));
    }

    /**
     * The users a Super Admin appointed to approve bookings, besides the Super Admins.
     *
     * @return list<int>
     */
    public static function approverIds(): array
    {
        return array_values(array_map(intval(...), (array) app(Settings::class)->get('booking_approver_ids')));
    }

    /** For example "Makmal 1, 23/12/2026 08:00–10:00". */
    public function label(): string
    {
        return sprintf('%s, %s %02d:00–%02d:00', $this->room->name, $this->date->format('d/m/Y'), $this->start_hour, $this->end_hour);
    }
}
