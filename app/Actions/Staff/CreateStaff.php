<?php

namespace App\Actions\Staff;

use App\Enums\AuditEvent;
use App\Models\Staff;
use App\Support\Audit;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CreateStaff
{
    use ResolvesUnit;

    /**
     * @param  array<string, mixed>  $details  Validated by StoreStaffRequest.
     */
    public function handle(array $details): Staff
    {
        return DB::transaction(function () use ($details): Staff {
            $staff = Staff::query()->create($this->withUnit(Arr::except($details, 'expertise')));
            $staff->setExpertise(array_values(array_filter($details['expertise'] ?? [])));
            Audit::record(AuditEvent::StaffCreated, $staff, new: ['staff_no' => $staff->staff_no, 'unit' => $staff->unit->name]);

            return $staff;
        });
    }
}
