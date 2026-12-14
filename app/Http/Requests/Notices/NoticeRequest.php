<?php

namespace App\Http\Requests\Notices;

use App\Enums\Visibility;
use App\Models\Notice;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** For a new notice and for changing one. The permission is checked by the route. */
class NoticeRequest extends FormRequest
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
            'description' => ['required', 'string', 'max:5000'],
            'category' => ['required', Rule::in(Notice::CATEGORIES)],
            'priority' => ['required', Rule::in(Notice::PRIORITIES)],
            'expires_at' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            // Only administrators choose these. They are ignored from anyone else.
            ...($this->fromManager() ? [
                'visibility' => ['required', Rule::enum(Visibility::class)->only(Visibility::allowedFor($user))],
                'is_pinned' => ['nullable', 'boolean'],
            ] : []),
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
            'title' => __('ui.notices.title'),
            'description' => __('ui.notices.description'),
            'category' => __('ui.common.category'),
            'priority' => __('ui.notices.priority_label'),
            'expires_at' => __('ui.notices.expires_at'),
            'visibility' => __('ui.calendar.visibility'),
            'is_pinned' => __('ui.notices.pin'),
        ]);
    }

    /**
     * The values as the notices table stores them.
     *
     * @return array<string, mixed>
     */
    public function details(): array
    {
        $expires = $this->validated('expires_at');

        return [
            ...$this->validated(),
            // The notice is shown until the end of that day.
            'expires_at' => $expires === null ? null : CarbonImmutable::parse($expires)->setTime(23, 59, 59),
            ...($this->fromManager() ? ['is_pinned' => $this->boolean('is_pinned')] : []),
        ];
    }

    private function fromManager(): bool
    {
        return $this->user()?->can('notices.manage') ?? false;
    }
}
