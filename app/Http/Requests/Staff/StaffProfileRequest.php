<?php

namespace App\Http\Requests\Staff;

use App\Enums\Expertise;
use App\Models\StaffProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** The permission is checked by the route. */
class StaffProfileRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...array_fill_keys(StaffProfile::LISTS, ['nullable', 'string', 'max:2000']),
            'education' => ['nullable', 'array', 'max:10'],
            'education.*.level' => ['required', Rule::in(StaffProfile::LEVELS)],
            'education.*.field' => ['required', 'string', 'max:255'],
            'education.*.institution' => ['required', 'string', 'max:255'],
            'education.*.year' => ['nullable', 'integer', 'between:1950,'.(now()->year + 10)],
            // The form always sends one empty value, so that no choice at all also arrives.
            'expertise' => ['nullable', 'array'],
            'expertise.*' => ['nullable', Rule::enum(Expertise::class)],
            ...UpdateStaffRequest::PHOTO_RULES,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['photo.*' => __('ui.staff.invalid.photo')];
    }

    /**
     * The same names as on the form.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return array_map(Str::lower(...), [
            ...array_combine(StaffProfile::LISTS, array_map(fn (string $field): string => __("ui.staff_profile.{$field}"), StaffProfile::LISTS)),
            'education' => __('ui.staff_profile.education'),
            'education.*.level' => __('ui.staff_profile.level_label'),
            'education.*.field' => __('ui.staff_profile.field'),
            'education.*.institution' => __('ui.staff_profile.institution'),
            'education.*.year' => __('ui.staff_profile.year'),
            'expertise.*' => __('ui.staff.expertise'),
        ]);
    }

    /**
     * The values as the staff_profiles table stores them.
     *
     * @return array<string, mixed>
     */
    public function profile(): array
    {
        $education = array_map(fn (array $item): array => [
            'level' => $item['level'], 'field' => $item['field'], 'institution' => $item['institution'],
            'year' => isset($item['year']) ? (int) $item['year'] : null,
        ], array_values($this->validated('education') ?? []));

        usort($education, fn (array $a, array $b): int => [array_search($a['level'], StaffProfile::LEVELS, true), $a['year'] ?? 0] <=> [array_search($b['level'], StaffProfile::LEVELS, true), $b['year'] ?? 0]);

        return [...Arr::only($this->validated(), StaffProfile::LISTS), 'education' => $education];
    }
}
