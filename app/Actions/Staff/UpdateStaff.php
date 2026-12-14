<?php

namespace App\Actions\Staff;

use App\Enums\AuditEvent;
use App\Models\Staff;
use App\Support\Audit;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UpdateStaff
{
    use ResolvesUnit;

    /**
     * @param  array<string, mixed>  $details  Validated by UpdateStaffRequest.
     */
    public function handle(Staff $staff, array $details): void
    {
        DB::transaction(function () use ($staff, $details): void {
            $before = $this->snapshot($staff);
            $staff->update($this->withUnit($details));
            $after = $this->snapshot($staff->load('unit'));

            $changed = array_keys(array_filter($after, fn (?string $value, string $field): bool => $value !== $before[$field], ARRAY_FILTER_USE_BOTH));

            if ($changed !== []) {
                Audit::record(AuditEvent::StaffUpdated, $staff, Arr::only($before, $changed), Arr::only($after, $changed));
            }
        });
    }

    /**
     * @return array<string, string|null>
     */
    private function snapshot(Staff $staff): array
    {
        return [
            'staff_no' => $staff->staff_no,
            'full_name' => $staff->full_name,
            'designation' => $staff->designation,
            'position' => $staff->position,
            'unit' => $staff->unit->name,
            'email' => $staff->email,
            'phone' => $staff->phone,
        ];
    }
}
