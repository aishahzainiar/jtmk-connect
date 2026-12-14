<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A file of an attendance report: the uploaded one, or the one with the signature. See DocumentFiles.
 *
 * @property int $id
 * @property bool $is_signed
 * @property string $original_name
 * @property string $mime_type
 * @property int $size_bytes
 * @property string $fingerprint SHA-256 of the contents
 * @property-read AttendanceReport $report
 */
#[Fillable(['is_signed', 'original_name', 'mime_type', 'size_bytes', 'fingerprint'])]
class AttendanceReportFile extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_signed' => 'boolean',
        ];
    }

    /** @return BelongsTo<AttendanceReport, $this> */
    public function report(): BelongsTo
    {
        return $this->belongsTo(AttendanceReport::class, 'attendance_report_id');
    }

    /** @return HasMany<AttendanceReportFileChunk, $this> */
    public function chunks(): HasMany
    {
        return $this->hasMany(AttendanceReportFileChunk::class);
    }
}
