<?php

namespace App\Models;

use App\Enums\AnnouncementStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $type
 * @property string $title
 * @property string $body
 * @property CarbonImmutable $announcement_date
 * @property AnnouncementStatus $status
 * @property User|null $author
 */
#[Fillable(['template_id', 'type', 'title', 'body', 'announcement_date', 'options', 'status', 'handed_off_at', 'confirmed_at', 'created_by'])]
class Announcement extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'announcement_date' => 'immutable_date:Y-m-d',
            'options' => 'array',
            'status' => AnnouncementStatus::class,
            'handed_off_at' => 'immutable_datetime',
            'confirmed_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }
}
