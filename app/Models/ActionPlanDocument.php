<?php

namespace App\Models;

use App\Enums\PlanDocumentKind;
use App\Enums\PlanDocumentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The proposal or the report of a program. See DocumentFiles.
 *
 * @property int $id
 * @property PlanDocumentKind $kind
 * @property PlanDocumentStatus $status
 * @property int $version
 * @property string|null $return_note
 * @property string $original_name
 * @property string $mime_type
 * @property int $size_bytes
 * @property CarbonImmutable $uploaded_at
 * @property-read User|null $uploader
 */
#[Fillable(['kind', 'status', 'version', 'return_note', 'original_name', 'mime_type', 'size_bytes', 'uploaded_by', 'uploaded_at', 'reviewed_by', 'reviewed_at'])]
class ActionPlanDocument extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => PlanDocumentKind::class,
            'status' => PlanDocumentStatus::class,
            'uploaded_at' => 'immutable_datetime',
            'reviewed_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<ActionPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(ActionPlan::class, 'action_plan_id');
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by')->withTrashed();
    }

    /** @return HasMany<ActionPlanDocumentChunk, $this> */
    public function chunks(): HasMany
    {
        return $this->hasMany(ActionPlanDocumentChunk::class);
    }
}
