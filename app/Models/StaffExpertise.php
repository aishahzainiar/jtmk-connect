<?php

namespace App\Models;

use App\Enums\Expertise;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One area that a person is an expert in.
 *
 * @property int $staff_id
 * @property Expertise $area
 */
#[Fillable(['area'])]
class StaffExpertise extends Model
{
    public $timestamps = false;

    protected $table = 'staff_expertise';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['area' => Expertise::class];
    }
}
