<?php

namespace App\Models;

use App\Enums\EmploymentStatus;
use Carbon\CarbonImmutable;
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
 * @property string|null $email Microsoft 365
 * @property string|null $official_email MyGovUC
 * @property string|null $phone
 * @property CarbonImmutable|null $date_of_birth
 * @property EmploymentStatus $employment_status
 * @property string|null $photo_path Not used. See StaffPhoto.
 * @property Unit $unit
 * @property User|null $user
 * @property StaffPhoto|null $photo
 * @property StaffProfile|null $profile
 */
#[Fillable(['staff_no', 'full_name', 'designation', 'position', 'unit_id', 'email', 'official_email', 'phone', 'date_of_birth', 'employment_status', 'photo_path'])]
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
            'date_of_birth' => 'immutable_date:Y-m-d',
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

    /** @return HasOne<StaffPhoto, $this> */
    public function photo(): HasOne
    {
        return $this->hasOne(StaffPhoto::class);
    }

    /** @return HasOne<StaffProfile, $this> */
    public function profile(): HasOne
    {
        return $this->hasOne(StaffProfile::class);
    }

    /** The address changes with the photo, so browsers never show an old one. */
    public function photoUrl(): ?string
    {
        return $this->photo === null ? null : route('staff.photo', ['staff' => $this, 'v' => $this->photo->updated_at?->timestamp], absolute: false);
    }

    /** @return HasMany<StaffExpertise, $this> */
    public function expertise(): HasMany
    {
        return $this->hasMany(StaffExpertise::class)->orderBy('id');
    }

    /**
     * @param  list<string>  $areas  Values of Expertise. The others are removed.
     */
    public function setExpertise(array $areas): void
    {
        $this->expertise()->whereNotIn('area', $areas)->delete();

        foreach ($areas as $area) {
            $this->expertise()->firstOrCreate(['area' => $area]);
        }

        $this->unsetRelation('expertise');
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
