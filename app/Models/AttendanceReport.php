<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * The attendance report of one person for one month. The head of department signs it,
 * and it is then printed for Unit Khidmat Pengurusan.
 *
 * @property int $id
 * @property int $staff_id
 * @property string $month For example 2026-12
 * @property string|null $note
 * @property int|null $uploaded_by
 * @property int|null $signed_by
 * @property string|null $signed_name
 * @property string|null $signed_position
 * @property CarbonImmutable|null $signed_at
 * @property CarbonImmutable $created_at
 * @property-read Staff $staff
 */
#[Fillable(['staff_id', 'month', 'note', 'uploaded_by', 'signed_by', 'signed_name', 'signed_position', 'signed_at'])]
class AttendanceReport extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'signed_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Staff, $this> */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class)->withTrashed();
    }

    /** @return HasMany<AttendanceReportFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(AttendanceReportFile::class);
    }

    public function isSigned(): bool
    {
        return $this->signed_at !== null;
    }

    /** The signed file once there is one, otherwise the uploaded one. */
    public function currentFile(): AttendanceReportFile
    {
        return $this->files->sortByDesc('is_signed')->firstOrFail();
    }

    /** Says what the file is, also after a download. Names such as "A/L" may not have their slash in a file name. */
    public function fileName(bool $isSigned): string
    {
        $name = Str::limit((string) preg_replace('/[\/\\\\:*?"<>|]+/', '-', $this->staff->full_name), 120, '');

        return "Laporan Kehadiran {$this->month} - {$name}".($isSigned ? ' (ditandatangani)' : '').'.pdf';
    }

    /** For messages, such as "STAF AHLI, 12/2026". */
    public function label(): string
    {
        return $this->staff->full_name.', '.substr($this->month, 5).'/'.substr($this->month, 0, 4);
    }
}
