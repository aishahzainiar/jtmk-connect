<?php

namespace App\Http\Requests\Information;

class InfoArticleRequest extends InformationRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'body' => ['required', 'string', 'max:20000'],
            'is_pinned' => ['nullable', 'boolean'],
        ];
    }

    public function details(): array
    {
        return [...$this->validated(), 'is_pinned' => $this->boolean('is_pinned')];
    }
}
