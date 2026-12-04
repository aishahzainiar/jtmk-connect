<?php

namespace App\Console\Commands;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role as RoleModel;

/** The password is typed at a hidden prompt, so it never reaches the shell history. */
#[Signature('jtmk:create-super-admin')]
#[Description('Create a Super Admin account')]
class CreateSuperAdmin extends Command
{
    use PasswordValidationRules, ProfileValidationRules;

    public function handle(): int
    {
        if (! RoleModel::query()->where('name', Role::SuperAdmin->value)->exists()) {
            $this->error('The roles are missing. Run "php artisan db:seed" first.');

            return self::FAILURE;
        }

        if (User::role(Role::SuperAdmin)->where('is_active', true)->exists()
            && ! $this->confirm('A Super Admin already exists. They can invite others inside the application. Create another one here?')) {
            return self::FAILURE;
        }

        $input = [
            'name' => $this->ask('Full name'),
            'email' => Str::lower((string) $this->ask('Email')),
            'password' => $this->secret('Password'),
            'password_confirmation' => $this->secret('Repeat the password'),
        ];

        $validator = Validator::make($input, [...$this->profileRules(), 'password' => $this->passwordRules()]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($validator): void {
            $user = new User($validator->validated());
            $user->forceFill(['is_active' => true, 'email_verified_at' => now()])->save();
            $user->assignRole(Role::SuperAdmin);
            Audit::record(AuditEvent::SuperAdminCreated, $user);
        });

        $this->info('Super Admin created. Log in and set up two-factor login.');

        return self::SUCCESS;
    }
}
