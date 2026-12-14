<?php

namespace App\Http\Requests\Users;

use App\Concerns\ProfileValidationRules;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** The permission to edit this account is checked by the route. */
class UpdateUserRequest extends FormRequest
{
    use ProfileValidationRules;

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim($this->string('email')->toString()))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $target */
        $target = $this->route('user');

        return [
            ...$this->profileRules($target->id),
            // Nobody changes their own role, so the form leaves it out for them.
            'role' => $this->user()?->can('changeRole', $target) ? ['sometimes', 'required', Rule::enum(Role::class)] : ['prohibited'],
            'staff_id' => [
                'nullable', 'integer',
                Rule::exists('staff', 'id')->whereNull('deleted_at'),
                Rule::unique(User::class, 'staff_id')->ignore($target->id),
            ],
        ];
    }
}
