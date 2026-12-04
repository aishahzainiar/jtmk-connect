<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;

/** The way back in when the only Super Admin lost their phone and recovery codes. */
#[Signature('jtmk:reset-two-factor {email}')]
#[Description('Remove two-factor login from an account, so it can be set up again')]
class ResetTwoFactor extends Command
{
    public function handle(DisableTwoFactorAuthentication $disable): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if ($user === null || ! $user->hasEnabledTwoFactorAuthentication()) {
            $this->error('No account with this email uses two-factor login.');

            return self::FAILURE;
        }

        if (! $this->confirm("Remove two-factor login from {$user->name}?")) {
            return self::FAILURE;
        }

        $disable($user);
        $this->info('Removed. The user can log in with their password and set it up again.');

        return self::SUCCESS;
    }
}
