<?php

namespace App\Http\Requests\Staff;

use App\Models\Staff;

/** The same rules as for new staff, but this person may keep their own code, email and unit. */
class UpdateStaffRequest extends StoreStaffRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->editing()) ?? false;
    }

    protected function editing(): ?Staff
    {
        $staff = $this->route('staff');

        return $staff instanceof Staff ? $staff : null;
    }
}
