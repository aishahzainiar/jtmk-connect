<?php

namespace App\Models;

use App\Enums\Visibility;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property string $type
 * @property CarbonImmutable $start_at
 * @property CarbonImmutable $end_at
 * @property bool $is_all_day
 * @property string|null $location
 * @property Visibility $visibility
 */
#[Fillable(['title', 'description', 'type', 'start_at', 'end_at', 'is_all_day', 'location', 'visibility', 'created_by'])]
class CalendarEvent extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_at' => 'immutable_datetime',
            'end_at' => 'immutable_datetime',
            'is_all_day' => 'boolean',
            'visibility' => Visibility::class,
        ];
    }

    public const string PUBLIC_HOLIDAY = 'public_holiday';

    /** In the order of the form. Each one needs a label in lang/{ms,en}/ui.php under calendar.type. */
    public const array TYPES = ['meeting', 'programme', 'deadline', 'academic', 'important_date', self::PUBLIC_HOLIDAY];

    /** Null when the event lasts until the end of the day. */
    public function endTime(): ?string
    {
        $time = $this->end_at->format('H:i');

        return $this->is_all_day || $time === '23:59' ? null : $time;
    }

    /**
     * Only rows whose visibility level the user may see.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $query->whereIn('visibility', Visibility::allowedFor($user));
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function between(Builder $query, CarbonImmutable $from, CarbonImmutable $to): void
    {
        $query->where('start_at', '<=', $to->endOfDay())->where('end_at', '>=', $from->startOfDay());
    }
}
