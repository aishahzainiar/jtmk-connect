<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Enums\Visibility;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $title
 * @property int $info_category_id
 * @property string $slug
 * @property string $body
 * @property bool $is_pinned
 * @property PublicationStatus $status
 * @property Visibility $visibility
 * @property InfoCategory $category
 */
#[Fillable(['info_category_id', 'title', 'slug', 'body', 'visibility', 'status', 'is_pinned'])]
class InfoArticle extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visibility' => Visibility::class,
            'status' => PublicationStatus::class,
            'is_pinned' => 'boolean',
        ];
    }

    /** @return BelongsTo<InfoCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(InfoCategory::class, 'info_category_id');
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
