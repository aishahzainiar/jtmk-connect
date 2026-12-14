<?php

namespace App\Http\Requests;

use App\Models\AttendanceReport;
use App\Support\Sql;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The filters above the list of attendance reports. The downloads use the same ones. */
class AttendanceReportFilterRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'month' => ['nullable', 'date_format:Y-m'],
            'status' => ['nullable', Rule::in(['waiting', 'signed'])],
        ];
    }

    /**
     * The reports that this user may see and that match the filters.
     *
     * @return Builder<AttendanceReport>
     */
    public function reports(): Builder
    {
        $user = $this->user() ?? abort(401);
        $search = $this->validated('search');

        return AttendanceReport::query()
            ->unless($user->can('viewEvery', AttendanceReport::class), fn ($q) => $q->where('staff_id', $user->staff_id))
            ->when($search, fn ($q) => $q->whereHas('staff', fn ($staff) => $staff->where('full_name', 'like', Sql::contains($search))))
            ->when($this->validated('month'), fn ($q, string $month) => $q->where('month', $month))
            ->when($this->validated('status'), fn ($q, string $status) => $status === 'signed' ? $q->whereNotNull('signed_at') : $q->whereNull('signed_at'));
    }
}
