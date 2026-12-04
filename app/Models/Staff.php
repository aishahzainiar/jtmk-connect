<?php

namespace App\Models;

use App\Enums\EmploymentStatus;
use Database\Factories\StaffFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $staff_no
 * @property string $full_name
 * @property string $designation
 * @property string|null $position
 * @property int $unit_id
 * @property string|null $email
 * @property string|null $phone
 * @property EmploymentStatus $employment_status
 * @property string|null $photo_path
 * @property Unit $unit
 * @property User|null $user
 */
#[Fillable(['staff_no', 'full_name', 'designation', 'position', 'unit_id', 'email', 'phone', 'employment_status', 'photo_path'])]
class Staff extends Model
{
    /** @use HasFactory<StaffFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'staff';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'employment_status' => EmploymentStatus::class,
        ];
    }

    /** @return BelongsTo<Unit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /** @return HasOne<User, $this> */
    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    /** @return HasMany<AttendanceRecord, $this> */
    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    /**
     * People who can still be given an account, for choosing in a form.
     *
     * @param  int|null  $include  The person already chosen.
     * @return array<int, array{id: int, name: string, email: string|null}>
     */
    public static function withoutAccount(?int $include = null): array
    {
        return self::query()
            ->where(fn ($q) => $q->whereDoesntHave('user')->when($include, fn ($inner) => $inner->orWhere('id', $include)))
            ->orderBy('full_name')->get()
            ->map(fn (self $staff): array => ['id' => $staff->id, 'name' => $staff->full_name, 'email' => $staff->email])
            ->all();
    }

    /**
     * Staff who are counted on the dashboard.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('employment_status', EmploymentStatus::Active);
    }
}
