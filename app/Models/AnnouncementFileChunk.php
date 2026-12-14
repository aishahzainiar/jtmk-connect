<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One piece of a file of an announcement. See DocumentFiles.
 *
 * @property int $position
 * @property string $data Base64
 */
#[Fillable(['position', 'data'])]
class AnnouncementFileChunk extends Model
{
    public $timestamps = false;
}
