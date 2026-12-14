<?php

namespace App\Actions\Staff;

use App\Enums\AuditEvent;
use App\Models\Staff;
use App\Models\Unit;
use App\Support\Audit;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CreateStaff
{
    /**
     * @param  array<string, mixed>  $details  Validated by StoreStaffRequest.
     */
    public function handle(array $details): Staff
    {
        return DB::transaction(function () use ($details): Staff {
            $unitId = $details['unit_id'] ?? Unit::query()->create([
                'name' => $details['unit_name'],
                'code' => $details['unit_code'],
                'sort_order' => (int) Unit::query()->max('sort_order') + 1,
            ])->id;

            $staff = Staff::query()->create([...Arr::except($details, ['unit_id', 'unit_name', 'unit_code']), 'unit_id' => $unitId]);
            Audit::record(AuditEvent::StaffCreated, $staff, new: ['staff_no' => $staff->staff_no, 'unit' => $staff->unit->name]);

            return $staff;
        });
    }
}
