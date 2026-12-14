<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Enums\Visibility;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $title
 * @property string $description
 * @property string $category
 * @property string $priority
 * @property PublicationStatus $status
 * @property Visibility $visibility
 * @property CarbonImmutable|null $publish_at
 * @property CarbonImmutable|null $expires_at
 * @property bool $is_pinned
 * @property int|null $author_id
 * @property User|null $author
 */
#[Fillable(['title', 'description', 'category', 'priority', 'visibility', 'status', 'publish_at', 'expires_at', 'is_pinned', 'document_id', 'author_id'])]
class Notice extends Model
{
    use SoftDeletes;

    /** In the order of the form. Each one needs a label in lang/{ms,en}/ui.php under notices. */
    public const array CATEGORIES = ['department', 'meeting', 'activity', 'reminder', 'instruction', 'programme', 'update'];

    public const array PRIORITIES = ['high', 'normal', 'low'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PublicationStatus::class,
            'visibility' => Visibility::class,
            'publish_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'is_pinned' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id')->withTrashed();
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
     * Published, already started and not yet expired.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function live(Builder $query): void
    {
        $query->where('status', PublicationStatus::Published)
            ->where(fn (Builder $q) => $q->whereNull('publish_at')->orWhere('publish_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /** The same rule as the live scope, for one notice. */
    public function isLive(): bool
    {
        return $this->status === PublicationStatus::Published
            && ($this->publish_at === null || $this->publish_at->lte(now()))
            && ($this->expires_at === null || $this->expires_at->gt(now()));
    }
}
