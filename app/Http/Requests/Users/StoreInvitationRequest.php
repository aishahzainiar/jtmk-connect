<?php

namespace App\Http\Requests\Users;

use App\Enums\Role;
use App\Models\Invitation;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreInvitationRequest extends FormRequest
{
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
        $notInvited = fn (string $column): Closure => function (string $attribute, mixed $value, Closure $fail) use ($column): void {
            if (Invitation::query()->open()->where($column, $value)->exists()) {
                $fail(__('ui.users.already_invited'));
            }
        };

        return [
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class), $notInvited('email')],
            'role' => ['required', Rule::enum(Role::class)],
            'staff_id' => [
                'nullable', 'integer',
                Rule::exists('staff', 'id')->whereNull('deleted_at'),
                Rule::unique(User::class, 'staff_id'),
                $notInvited('staff_id'),
            ],
        ];
    }
}
