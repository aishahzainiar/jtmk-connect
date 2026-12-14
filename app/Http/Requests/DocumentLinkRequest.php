<?php

namespace App\Http\Requests;

use App\Enums\Visibility;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** The permission is checked by the route. */
class DocumentLinkRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return [
            'title' => ['required', 'string', 'min:3', 'max:255'],
            // Only https, so a link can never run a script or open a file on the computer.
            'url' => ['required', 'string', 'max:2048', 'url:https'],
            'description' => ['nullable', 'string', 'max:500'],
            'visibility' => ['required', Rule::enum(Visibility::class)->only(Visibility::allowedFor($user))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['url.url' => __('ui.links.url_invalid')];
    }

    /**
     * The same names as on the form.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return array_map(Str::lower(...), [
            'title' => __('ui.info.title'),
            'url' => __('ui.links.url'),
            'description' => __('ui.info.description'),
            'visibility' => __('ui.calendar.visibility'),
        ]);
    }
}
