<?php

namespace App\Actions\Staff;

use App\Enums\AuditEvent;
use App\Models\Invitation;
use App\Models\Staff;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Archives the record: it disappears from the system, but old attendance and the audit log stay complete. */
class DeleteStaff
{
    public function handle(Staff $staff): void
    {
        // Only a Super Admin may close an account, so it does not happen here by the way.
        if ($staff->user?->is_active) {
            throw ValidationException::withMessages(['staff' => __('ui.staff.delete_has_account')]);
        }

        DB::transaction(function () use ($staff): void {
            Invitation::query()->waiting()->where('staff_id', $staff->id)->update(['revoked_at' => now()]);
            $staff->delete();
            Audit::record(AuditEvent::StaffDeleted, $staff, old: ['staff_no' => $staff->staff_no, 'unit' => $staff->unit->name]);
        });
    }
}
