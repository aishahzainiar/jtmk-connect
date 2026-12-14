<?php

namespace App\Http\Requests\Announcements;

use App\Models\Announcement;
use App\Support\DocumentFiles;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** For a new announcement and for changing one. The permission is checked by the route. */
class AnnouncementRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'type' => ['required', Rule::in(Announcement::TYPES)],
            'announcement_date' => ['required', 'date_format:Y-m-d'],
            'body' => ['required', 'string', 'max:5000'],
            'action_for' => ['required', Rule::in(Announcement::ACTION_FOR)],
            'staff_ids' => ['exclude_unless:action_for,selected', 'required', 'array', 'max:500'],
            'staff_ids.*' => ['integer', 'distinct', Rule::exists('staff', 'id')->withoutTrashed()],
            'files' => ['nullable', 'array', 'max:'.Announcement::MAX_FILES],
            'files.*' => ['file', 'extensions:'.implode(',', DocumentFiles::EXTENSIONS), 'max:'.DocumentFiles::MAX_KILOBYTES],
            'remove_files' => ['nullable', 'array'],
            'remove_files.*' => ['integer'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function messages(): array
    {
        return [
            'staff_ids.required' => __('ui.announcements.staff_required'),
            'files.max' => __('ui.announcements.files_count'),
            'files.*.extensions' => __('ui.info.file_type'),
            'files.*.max' => __('ui.announcements.files_size'),
            // PHP itself refused the file.
            'files.*.uploaded' => __('ui.announcements.files_size'),
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $announcement = $this->route('announcement');
            $kept = $announcement instanceof Announcement ? $announcement->files()->whereNotIn('id', $this->array('remove_files'))->count() : 0;

            if ($validator->errors()->has('files') || $validator->errors()->has('files.*')) {
                return;
            }

            if ($kept + count($this->uploads()) > Announcement::MAX_FILES) {
                $validator->errors()->add('files', __('ui.announcements.files_count'));
            } elseif (array_sum(array_map(fn (UploadedFile $file): int => (int) $file->getSize(), $this->uploads())) > DocumentFiles::MAX_KILOBYTES * 1024) {
                $validator->errors()->add('files', __('ui.announcements.files_size'));
            }
        }];
    }

    /**
     * Without the files and the staff, which have tables of their own.
     *
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return Arr::only($this->validated(), ['title', 'type', 'announcement_date', 'body', 'action_for']);
    }

    /**
     * @return list<UploadedFile>
     */
    public function uploads(): array
    {
        return array_values(array_filter(Arr::wrap($this->file('files')), fn (mixed $file): bool => $file instanceof UploadedFile));
    }

    /**
     * The same names as on the form.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return array_map(Str::lower(...), [
            'title' => __('ui.announcements.title'),
            'type' => __('ui.announcements.type_label'),
            'announcement_date' => __('ui.common.date'),
            'body' => __('ui.announcements.body'),
            'action_for' => __('ui.announcements.action_for_label'),
            'staff_ids.*' => __('ui.announcements.action_staff'),
            'files' => __('ui.announcements.files'),
            'files.*' => __('ui.announcements.files'),
        ]);
    }
}
