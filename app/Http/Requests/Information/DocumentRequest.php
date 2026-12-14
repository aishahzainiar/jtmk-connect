<?php

namespace App\Http\Requests\Information;

use App\Models\Document;
use App\Support\DocumentFiles;
use Illuminate\Support\Arr;

class DocumentRequest extends InformationRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_important' => ['nullable', 'boolean'],
            'file' => [
                $this->route('document') instanceof Document ? 'nullable' : 'required',
                'file',
                'extensions:'.implode(',', DocumentFiles::EXTENSIONS),
                'max:'.DocumentFiles::MAX_KILOBYTES,
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'file.extensions' => __('ui.info.file_type'),
            'file.max' => __('ui.info.file_size'),
            // PHP itself refused the file.
            'file.uploaded' => __('ui.info.file_size'),
        ];
    }

    public function details(): array
    {
        return [...Arr::except($this->validated(), 'file'), 'is_important' => $this->boolean('is_important')];
    }
}
