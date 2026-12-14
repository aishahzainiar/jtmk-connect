<?php

namespace App\Http\Requests\Attendance;

use App\Enums\CategoryKind;
use App\Enums\EmploymentStatus;
use App\Models\AttendanceCategory;
use App\Models\AttendanceRecord;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** For a new record and for changing one. The permission is checked by the route. */
class AttendanceRecordRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // Most records are for one day, so the end date may be left empty.
        if (! $this->filled('end_date')) {
            $this->merge(['end_date' => $this->input('start_date')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $current = $this->record()?->category_id;

        return [
            // Only a Super Admin chooses the person. It is ignored from anyone else.
            ...($this->record() === null && $this->choosesStaff() ? [
                'staff_id' => ['required', 'integer', Rule::exists('staff', 'id')->where('employment_status', EmploymentStatus::Active->value)->whereNull('deleted_at')],
            ] : []),
            // A record keeps its category when that category is no longer offered.
            'category' => ['required', 'string', Rule::exists('attendance_categories', 'code')
                ->where(fn (Builder $query) => $query->where(fn (Builder $inner) => $inner->where('is_active', true)->when($current, fn (Builder $q) => $q->orWhere('id', $current))))],
            'start_date' => ['required', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date', 'before:2100-01-01'],
            // Without times, the record is for the whole day.
            'start_time' => ['nullable', 'required_with:end_time', 'date_format:H:i'],
            'end_time' => ['nullable', 'required_with:start_time', 'date_format:H:i', 'after:start_time'],
            'details' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->record() === null && ! $this->choosesStaff() && $this->user()?->staff?->employment_status !== EmploymentStatus::Active) {
                $validator->errors()->add('category', __('ui.attendance.no_staff'));
            }
        }];
    }

    /**
     * The same names as on the form.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return array_map(Str::lower(...), [
            'staff_id' => __('ui.attendance.staff'),
            'category' => __('ui.common.category'),
            'start_date' => __('ui.calendar.start_date'),
            'end_date' => __('ui.calendar.end_date'),
            'start_time' => __('ui.calendar.start_time'),
            'end_time' => __('ui.calendar.end_time'),
            'details' => __('ui.attendance.details'),
        ]);
    }

    /** Who a new record is for. */
    public function staffId(): int
    {
        return (int) ($this->choosesStaff() ? $this->validated('staff_id') : $this->user()?->staff_id);
    }

    /**
     * The values as the attendance_records table stores them.
     *
     * @return array<string, mixed>
     */
    public function details(): array
    {
        $category = AttendanceCategory::query()->where('code', $this->validated('category'))->firstOrFail();
        // Leave and presence are always for whole days.
        $hasTimes = $category->kind === CategoryKind::Movement && $this->validated('start_time') !== null;

        return [
            'category_id' => $category->id,
            'start_date' => $this->validated('start_date'),
            'end_date' => $this->validated('end_date'),
            // With seconds, as MySQL returns them, so that times can be compared.
            'start_time' => $hasTimes ? $this->validated('start_time').':00' : null,
            'end_time' => $hasTimes ? $this->validated('end_time').':00' : null,
            'details' => $this->validated('details'),
        ];
    }

    private function record(): ?AttendanceRecord
    {
        $record = $this->route('record');

        return $record instanceof AttendanceRecord ? $record : null;
    }

    private function choosesStaff(): bool
    {
        return $this->user()?->can('attendance.verify') ?? false;
    }
}
