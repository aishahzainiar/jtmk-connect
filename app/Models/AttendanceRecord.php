<?php

namespace App\Models;

use App\Enums\RecordStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $staff_id
 * @property int $category_id
 * @property CarbonImmutable $start_date
 * @property CarbonImmutable $end_date
 * @property string|null $start_time
 * @property string|null $end_time
 * @property string|null $details
 * @property string|null $private_remarks
 * @property RecordStatus $status
 * @property int|null $created_by
 * @property Staff $staff
 * @property AttendanceCategory $category
 */
#[Fillable(['staff_id', 'category_id', 'start_date', 'end_date', 'start_time', 'end_time', 'details', 'private_remarks', 'status', 'source', 'created_by', 'verified_by', 'verified_at'])]
class AttendanceRecord extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'immutable_date:Y-m-d',
            'end_date' => 'immutable_date:Y-m-d',
            'verified_at' => 'immutable_datetime',
            'status' => RecordStatus::class,
        ];
    }

    /** @return BelongsTo<Staff, $this> */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class)->withTrashed();
    }

    /** @return BelongsTo<AttendanceCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(AttendanceCategory::class, 'category_id');
    }

    /** For messages, such as "Kursus / Latihan, 18/11/2026 – 19/11/2026". */
    public function label(): string
    {
        $dates = array_unique([$this->start_date->format('d/m/Y'), $this->end_date->format('d/m/Y')]);

        return $this->category->name.', '.implode(' – ', $dates);
    }

    public function isWholeDay(): bool
    {
        return $this->start_time === null;
    }

    public function covers(CarbonImmutable $date): bool
    {
        return $date->betweenIncluded($this->start_date, $this->end_date);
    }

    /**
     * Records that a Super Admin still has to verify.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function waiting(Builder $query): void
    {
        $query->where('status', RecordStatus::Pending)->whereIn('staff_id', Staff::query()->active()->select('id'));
    }

    /**
     * Records that share at least one date with the period.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function overlapping(Builder $query, CarbonImmutable $from, CarbonImmutable $to): void
    {
        $query->where('start_date', '<=', $to->toDateString())
            ->where('end_date', '>=', $from->toDateString());
    }
}
