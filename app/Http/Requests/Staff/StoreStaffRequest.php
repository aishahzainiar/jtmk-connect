<?php

namespace App\Http\Requests\Staff;

use App\Enums\Expertise;
use App\Models\Staff;
use App\Models\Unit;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** A unit is called "Trek" on screen. It is either an existing one (unit_id) or a new one (unit_name). */
class StoreStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Staff::class) ?? false;
    }

    /** The staff record being changed, or null for a new one. */
    protected function editing(): ?Staff
    {
        return null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'staff_no' => Str::upper($this->string('staff_no')->toString()),
            'email' => $this->filled('email') ? Str::lower($this->string('email')->toString()) : null,
            'official_email' => $this->filled('official_email') ? Str::lower($this->string('official_email')->toString()) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $staff = $this->editing();

        return [
            // Archived staff keep their number, so it cannot be used again.
            'staff_no' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9]+([\-\/][A-Z0-9]+)*$/', Rule::unique(Staff::class)->ignore($staff)],
            'full_name' => ['required', 'string', 'min:3', 'max:255', 'regex:/^[\pL\pM\s@\'’.\/\-]+$/u'],
            'designation' => ['required', 'string', 'min:2', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'unit_id' => ['nullable', 'required_without:unit_name', 'integer', Rule::exists(Unit::class, 'id')->where(fn (Builder $q) => $q->where('is_active', true)->orWhere('id', $staff?->unit_id))],
            'unit_name' => ['nullable', 'prohibits:unit_id', 'string', 'min:2', 'max:255', Rule::unique(Unit::class, 'name')],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique(Staff::class)->ignore($staff)->withoutTrashed()],
            'official_email' => ['nullable', 'string', 'email', 'max:255', Rule::unique(Staff::class)->ignore($staff)->withoutTrashed()],
            // 7 to 15 digits, with spaces, dashes and brackets in between.
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?(?:[\s()\-]*\d){7,15}$/'],
            'date_of_birth' => ['nullable', 'date_format:Y-m-d', 'after:1920-01-01', 'before:today'],
            // The form always sends one empty value, so that no choice at all also arrives.
            'expertise' => ['nullable', 'array'],
            'expertise.*' => ['nullable', Rule::enum(Expertise::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'staff_no.regex' => __('ui.staff.invalid.staff_no'),
            'full_name.regex' => __('ui.staff.invalid.full_name'),
            'phone.regex' => __('ui.staff.invalid.phone'),
        ];
    }

    /**
     * The same names as on the form.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return array_map(Str::lower(...), [
            'staff_no' => __('ui.staff.number'),
            'full_name' => __('ui.staff.full_name'),
            'designation' => __('ui.staff.designation'),
            'position' => __('ui.staff.position'),
            'unit_id' => __('ui.staff.unit'),
            'unit_name' => __('ui.staff.unit'),
            'email' => __('ui.staff.email'),
            'official_email' => __('ui.staff.official_email'),
            'phone' => __('ui.staff.phone'),
            'date_of_birth' => __('ui.staff.date_of_birth'),
            'expertise.*' => __('ui.staff.expertise'),
        ]);
    }
}
