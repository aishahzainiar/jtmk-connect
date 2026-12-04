<?php

namespace App\Providers;

use App\Enums\AuditEvent;
use App\Models\User;
use App\Support\Audit;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configurePasswordResetEmail();
        $this->recordAccountEvents();
    }

    /** In the reader's language, with a link built from APP_URL so a forged Host header cannot change it. */
    private function configurePasswordResetEmail(): void
    {
        ResetPassword::toMailUsing(fn (User $user, string $token): MailMessage => (new MailMessage)
            ->subject(__('mail.reset.subject', ['app' => config('app.name')]))
            ->greeting(__('mail.greeting'))
            ->line(__('mail.reset.intro'))
            ->action(__('mail.reset.action'), rtrim((string) config('app.url'), '/').route('password.reset', ['token' => $token, 'email' => $user->email], false))
            ->line(__('mail.reset.expiry', ['minutes' => config('auth.passwords.users.expire')]))
            ->line(__('mail.reset.ignore')));
    }

    /** Account changes that happen inside Laravel and Fortify rather than in our own actions. */
    private function recordAccountEvents(): void
    {
        Event::listen(fn (Login $event) => $this->recordByUser(AuditEvent::Login, $event->user));
        Event::listen(fn (PasswordReset $event) => $this->recordByUser(AuditEvent::PasswordReset, $event->user));
        Event::listen(fn (TwoFactorAuthenticationConfirmed $event) => $this->recordByUser(AuditEvent::TwoFactorEnabled, $event->user));

        Event::listen(function (TwoFactorAuthenticationDisabled $event): void {
            // Fortify also fires this when an unfinished setup is thrown away.
            // The signed-in user is recorded, because a Super Admin can do this for someone else.
            if ($event->user->wasChanged('two_factor_confirmed_at')) {
                Audit::record(AuditEvent::TwoFactorDisabled, $event->user);
            }
        });
    }

    private function recordByUser(AuditEvent $event, mixed $user): void
    {
        if ($user instanceof User) {
            Audit::record($event, $user, by: $user);
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
