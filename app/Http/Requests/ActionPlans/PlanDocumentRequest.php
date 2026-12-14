<?php

namespace App\Http\Requests\ActionPlans;

use App\Support\DocumentFiles;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/** The route checks who may send a document. */
class PlanDocumentRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['file' => ['bail', 'required', 'file', 'extensions:pdf,doc,docx', 'max:'.DocumentFiles::MAX_KILOBYTES]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.extensions' => __('ui.action_plans.file_type'),
            'file.max' => __('ui.info.file_size'),
            // PHP itself refused the file.
            'file.uploaded' => __('ui.info.file_size'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['file' => Str::lower(__('ui.info.file'))];
    }
}
