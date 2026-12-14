<?php

namespace App\Http\Requests;

use App\Enums\EmploymentStatus;
use App\Models\AttendanceReport;
use App\Models\User;
use App\Support\DocumentFiles;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** The permission is checked by the route. */
class AttendanceReportRequest extends FormRequest
{
    /** People upload for themselves, whatever the form says. Only a Super Admin chooses the person. */
    protected function prepareForValidation(): void
    {
        /** @var User $user */
        $user = $this->user();

        if (! $user->can('attendance.update')) {
            $this->merge(['staff_id' => $user->staff_id]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $report = $this->route('report');
        $current = $report instanceof AttendanceReport ? $report : null;

        return [
            'staff_id' => ['bail', 'required', 'integer',
                // A report of somebody who left can still be corrected.
                Rule::exists('staff', 'id')->where(fn (Builder $q) => $q->where(fn (Builder $inner) => $inner
                    ->where('employment_status', EmploymentStatus::Active->value)->whereNull('deleted_at')
                    ->when($current, fn (Builder $same) => $same->orWhere('id', $current?->staff_id)))),
            ],
            'month' => ['bail', 'required', 'date_format:Y-m', 'after:2000-01', 'before_or_equal:'.now()->format('Y-m'),
                Rule::unique(AttendanceReport::class)->ignore($current)->withoutTrashed()->where('staff_id', $this->input('staff_id')),
            ],
            'note' => ['nullable', 'string', 'max:500'],
            'file' => ['bail', $current === null ? 'required' : 'nullable', 'file', 'extensions:pdf', 'mimetypes:application/pdf', 'max:'.DocumentFiles::MAX_KILOBYTES,
                function (string $attribute, mixed $value, Closure $fail): void {
                    $contents = $value instanceof UploadedFile ? (string) $value->get() : '';

                    if (! str_contains(substr($contents, 0, 1024), '%PDF-')) {
                        $fail(__('ui.attendance_reports.only_pdf'));
                    } elseif (str_contains($contents, '/Encrypt')) {
                        // A locked file cannot be signed later.
                        $fail(__('ui.attendance_reports.locked'));
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'staff_id.required' => __($this->user()?->can('attendance.update') ? 'ui.attendance_reports.choose_staff' : 'ui.attendance.no_staff'),
            'month.unique' => __('ui.attendance_reports.duplicate'),
            'month.before_or_equal' => __('ui.attendance_reports.future'),
            'file.extensions' => __('ui.attendance_reports.only_pdf'),
            'file.mimetypes' => __('ui.attendance_reports.only_pdf'),
            'file.max' => __('ui.info.file_size'),
            // PHP itself refused the file.
            'file.uploaded' => __('ui.info.file_size'),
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
            'staff_id' => __('ui.attendance.staff'),
            'month' => __('ui.common.month'),
            'note' => __('ui.info.description'),
            'file' => __('ui.info.file'),
        ]);
    }
}
