<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A file or picture that belongs to an announcement. See DocumentFiles.
 *
 * @property int $id
 * @property string $link_key
 * @property string $original_name
 * @property string $mime_type
 * @property int $size_bytes
 */
#[Fillable(['original_name', 'mime_type', 'size_bytes'])]
class AnnouncementFile extends Model
{
    use HasUlids;

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['link_key'];
    }

    /** The link is in a message, so it holds a key that cannot be guessed. */
    public function getRouteKeyName(): string
    {
        return 'link_key';
    }

    /** @return HasMany<AnnouncementFileChunk, $this> */
    public function chunks(): HasMany
    {
        return $this->hasMany(AnnouncementFileChunk::class);
    }
}
