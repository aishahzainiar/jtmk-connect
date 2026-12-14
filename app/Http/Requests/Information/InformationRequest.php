<?php

namespace App\Http\Requests\Information;

use App\Enums\Visibility;
use App\Models\InfoCategory;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** What every item on the information hub has. The permission is checked by the route. */
abstract class InformationRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return [
            'info_category_id' => ['required', 'integer', Rule::exists(InfoCategory::class, 'id')],
            'visibility' => ['required', Rule::enum(Visibility::class)->only(Visibility::allowedFor($user))],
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
            'info_category_id' => __('ui.common.category'),
            'visibility' => __('ui.calendar.visibility'),
            'title' => __('ui.info.title'),
            'name' => __('ui.common.name'),
            'body' => __('ui.info.body'),
            'description' => __('ui.info.description'),
            'file' => __('ui.info.file'),
            'phone' => __('ui.info.phone'),
            'extension' => __('ui.info.extension_number'),
            'email' => __('account.email_short'),
        ]);
    }

    /**
     * The values as the table stores them.
     *
     * @return array<string, mixed>
     */
    abstract public function details(): array;
}
