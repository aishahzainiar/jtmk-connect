<?php

namespace App\Http\Requests\Users;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\Role;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Adding an account directly follows the same permissions as inviting someone. */
class StoreUserRequest extends FormRequest
{
    use PasswordValidationRules, ProfileValidationRules;

    public function authorize(): bool
    {
        // An unknown role is a validation error, not a permission problem.
        $role = Role::tryFrom($this->string('role')->toString());

        return $this->user()?->can('create', [Invitation::class, $role]) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim($this->string('email')->toString()))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'role' => ['required', Rule::enum(Role::class)],
            'staff_id' => [
                'nullable', 'integer',
                Rule::exists('staff', 'id')->whereNull('deleted_at'),
                Rule::unique(User::class, 'staff_id'),
            ],
        ];
    }
}
