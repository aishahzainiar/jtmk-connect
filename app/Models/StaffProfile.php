<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * What a person tells about themselves on their profile. Every staff member can read it.
 *
 * @property int $staff_id
 * @property list<array{level: string, field: string, institution: string, year: int|null}>|null $education From the lowest level to the highest.
 */
#[Fillable(['staff_id', 'main_tasks', 'jtmk_tasks', 'psis_tasks', 'external_tasks', 'other_tasks', 'talents', 'education'])]
class StaffProfile extends Model
{
    /** Each is a text with one item on each line. Labels are in lang/{ms,en}/ui.php under staff_profile. */
    public const array LISTS = ['main_tasks', 'jtmk_tasks', 'psis_tasks', 'external_tasks', 'other_tasks', 'talents'];

    /** From the lowest to the highest. */
    public const array LEVELS = ['diploma', 'degree', 'master', 'phd'];

    protected $primaryKey = 'staff_id';

    public $incrementing = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['education' => 'array'];
    }
}
