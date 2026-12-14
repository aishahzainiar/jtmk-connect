<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One piece of an uploaded file. See DocumentFiles.
 *
 * @property int $document_id
 * @property int $position
 * @property string $data Base64
 */
#[Fillable(['document_id', 'position', 'data'])]
class DocumentChunk extends Model
{
    public $timestamps = false;
}
