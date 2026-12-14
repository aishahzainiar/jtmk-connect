<?php

namespace App\Http\Requests\Information;

class ContactRequest extends InformationRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'name' => ['required', 'string', 'min:3', 'max:255'],
            // 3 to 15 digits, because emergency numbers are short.
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?(?:[\s()\-]*\d){3,15}$/'],
            'extension' => ['nullable', 'string', 'max:10', 'regex:/^\d+$/'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => __('ui.info.phone_invalid'),
            'extension.regex' => __('ui.info.extension_invalid'),
        ];
    }

    public function details(): array
    {
        return $this->validated();
    }
}
