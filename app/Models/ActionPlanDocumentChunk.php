<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One piece of a document of a program. See DocumentFiles.
 *
 * @property int $position
 * @property string $data Base64
 */
#[Fillable(['position', 'data'])]
class ActionPlanDocumentChunk extends Model
{
    public $timestamps = false;
}
