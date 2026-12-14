<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A laboratory or a lecture room. The migration adds them, and administrators fill in the details.
 *
 * @property int $id
 * @property string $type "lab" or "lecture", as the pictures in public/images/facilities.
 * @property string $name
 * @property string|null $location
 * @property int|null $capacity
 * @property string|null $description
 * @property string|null $equipment One item on each line.
 * @property int|null $supervisor_id
 * @property-read Staff|null $supervisor
 */
#[Fillable(['name', 'location', 'capacity', 'description', 'equipment', 'supervisor_id'])]
class Room extends Model
{
    /** @return BelongsTo<Staff, $this> */
    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'supervisor_id');
    }
}
