<?php

namespace App\Services\Attendance;

use App\Enums\DayStatus;
use App\Models\AttendanceCategory;

/**
 * One person's status on one date.
 */
final readonly class StaffDay
{
    public function __construct(
        public DayStatus $status,
        public ?AttendanceCategory $category = null,
    ) {}
}
