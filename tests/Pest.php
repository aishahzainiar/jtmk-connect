<?php

use App\Enums\RecordStatus;
use App\Enums\Role;
use App\Models\AttendanceCategory;
use App\Models\AttendanceRecord;
use App\Models\Staff;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)
    ->beforeEach(fn () => $this->seed(DatabaseSeeder::class))
    ->in('Feature/Access', 'Feature/ActionPlans', 'Feature/Attendance', 'Feature/Bookings', 'Feature/Information', 'Feature/Interface', 'Feature/Notifications', 'Feature/Staff', 'Feature/Users');

/** A Wednesday without any holiday in the test data. */
const WORKING_DAY = '2026-11-18';

function userWithRole(Role $role): User
{
    return User::factory()->create()->assignRole($role->value);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function attendance(Staff $staff, string $code, array $attributes = []): AttendanceRecord
{
    return AttendanceRecord::query()->create([
        'staff_id' => $staff->id,
        'category_id' => AttendanceCategory::query()->where('code', $code)->firstOrFail()->id,
        'start_date' => WORKING_DAY,
        'end_date' => WORKING_DAY,
        'status' => RecordStatus::Confirmed,
        ...$attributes,
    ]);
}
