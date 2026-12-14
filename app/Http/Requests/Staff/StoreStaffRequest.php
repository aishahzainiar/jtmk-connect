<?php

namespace App\Http\Requests\Staff;

use App\Enums\EmploymentStatus;
use App\Models\Staff;
use App\Models\Unit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** The unit is either an existing one (unit_id) or a new one (unit_name and unit_code). */
class StoreStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Staff::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => $this->filled('email') ? Str::lower($this->string('email')->toString()) : null,
            'unit_code' => $this->filled('unit_code') ? Str::upper($this->string('unit_code')->toString()) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Archived staff keep their number, so it cannot be used again.
            'staff_no' => ['required', 'string', 'max:30', Rule::unique(Staff::class)],
            'full_name' => ['required', 'string', 'max:255'],
            'designation' => ['required', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'unit_id' => ['nullable', 'required_without:unit_name', 'integer', Rule::exists(Unit::class, 'id')->where('is_active', true)],
            'unit_name' => ['nullable', 'prohibits:unit_id', 'string', 'max:255', Rule::unique(Unit::class, 'name')],
            'unit_code' => ['nullable', 'required_with:unit_name', 'string', 'max:20', Rule::unique(Unit::class, 'code')],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]+$/'],
            'employment_status' => ['required', Rule::enum(EmploymentStatus::class)],
        ];
    }
}
