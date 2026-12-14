<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A small square JPEG, kept apart from the staff table so that lists of staff stay light.
 *
 * @property int $staff_id
 * @property string $data Base64
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['staff_id', 'data'])]
class StaffPhoto extends Model
{
    protected $primaryKey = 'staff_id';

    public $incrementing = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['updated_at' => 'immutable_datetime'];
    }
}
