<?php

namespace App\Models;

use App\Enums\Visibility;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property string $original_name
 * @property string $stored_path
 * @property string $mime_type
 * @property int $size_bytes
 * @property int|null $info_category_id
 * @property bool $is_important
 * @property bool $is_pinned
 * @property Visibility $visibility
 * @property CarbonImmutable $updated_at
 * @property InfoCategory|null $category
 */
#[Fillable(['info_category_id', 'title', 'description', 'original_name', 'stored_path', 'mime_type', 'size_bytes', 'visibility', 'is_important', 'is_pinned', 'uploaded_by'])]
class Document extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visibility' => Visibility::class,
            'is_important' => 'boolean',
            'is_pinned' => 'boolean',
        ];
    }

    /** @return BelongsTo<InfoCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(InfoCategory::class, 'info_category_id');
    }

    /** @return HasMany<DocumentChunk, $this> */
    public function chunks(): HasMany
    {
        return $this->hasMany(DocumentChunk::class);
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
}
