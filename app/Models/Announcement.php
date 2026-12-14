<?php

namespace App\Models;

use App\Enums\AnnouncementStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $type
 * @property string $title
 * @property string $body
 * @property CarbonImmutable $announcement_date
 * @property string $action_for Who must act. One of ACTION_FOR.
 * @property AnnouncementStatus $status
 * @property User|null $author
 */
#[Fillable(['template_id', 'type', 'title', 'body', 'announcement_date', 'action_for', 'options', 'status', 'handed_off_at', 'confirmed_at', 'created_by'])]
class Announcement extends Model
{
    /** In the order of the form. Each one needs a label in lang/{ms,en}/ui.php under announcements.type. */
    public const array TYPES = ['general', 'important', 'meeting', 'programme', 'reminder', 'instruction', 'daily_attendance', 'custom'];

    public const array ACTION_FOR = ['none', 'all', 'selected'];

    public const int MAX_FILES = 5;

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

    /** @return HasMany<AnnouncementFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(AnnouncementFile::class)->orderBy('id');
    }

    /** @return BelongsToMany<Staff, $this> The people who must act, when only some of them must. */
    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(Staff::class)->orderBy('full_name');
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }
}
