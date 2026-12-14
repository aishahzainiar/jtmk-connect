<?php

namespace App\Http\Requests;

use App\Enums\EmploymentStatus;
use App\Support\Settings;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'department_name' => ['required', 'string', 'max:150'],
            'announcement_footer' => ['required', 'string', 'max:200'],
            'medical_leave_visibility' => ['required', Rule::in([Settings::MEDICAL_GENERIC, Settings::MEDICAL_HIDDEN])],
            'whatsapp_merge_leave' => ['required', 'boolean'],
            'working_days' => ['required', 'array', 'min:1'],
            'working_days.*' => ['integer', 'between:1,7', 'distinct'],
            'head_staff_id' => ['nullable', 'integer', Rule::exists('staff', 'id')->where(fn (Builder $q) => $q->where('employment_status', EmploymentStatus::Active->value)->whereNull('deleted_at'))],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        $days = array_map(intval(...), array_values((array) $this->validated('working_days')));
        sort($days);

        return [
            'department_name' => $this->validated('department_name'),
            'announcement_footer' => $this->validated('announcement_footer'),
            'medical_leave_visibility' => $this->validated('medical_leave_visibility'),
            'whatsapp_merge_leave' => $this->boolean('whatsapp_merge_leave'),
            'working_days' => $days,
            'head_staff_id' => (int) $this->validated('head_staff_id'),
        ];
    }
}
