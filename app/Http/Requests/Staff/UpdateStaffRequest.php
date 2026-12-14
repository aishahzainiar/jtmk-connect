<?php

namespace App\Http\Requests\Staff;

use App\Models\Staff;

/** The same rules as for new staff, but this person may keep their own code, email and unit. */
class UpdateStaffRequest extends StoreStaffRequest
{
    /** The browser makes the photo small first, so these limits are only reached without it. */
    public const array PHOTO_RULES = [
        'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=4096,max_height=4096'],
        'remove_photo' => ['nullable', 'boolean'],
    ];

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->editing()) ?? false;
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),
            ...self::PHOTO_RULES,
        ];
    }

    public function messages(): array
    {
        return [...parent::messages(), 'photo.*' => __('ui.staff.invalid.photo')];
    }

    protected function editing(): ?Staff
    {
        $staff = $this->route('staff');

        return $staff instanceof Staff ? $staff : null;
    }
}
