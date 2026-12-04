<?php

namespace App\Notifications;

use App\Models\Invitation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/** Sent immediately and never queued, so the secret link is not stored in the jobs table. */
class InvitationNotification extends Notification
{
    public function __construct(private readonly Invitation $invitation, private readonly string $token) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('mail.invitation.subject', ['app' => config('app.name')]))
            ->greeting(__('mail.greeting'))
            ->line(__('mail.invitation.intro', [
                'name' => $this->invitation->inviter->name,
                'app' => config('app.name'),
                'role' => __('ui.roles.'.$this->invitation->role->value),
            ]))
            ->action(__('mail.invitation.action'), $this->url())
            ->line(__('mail.invitation.expiry', ['hours' => Invitation::VALID_HOURS]))
            ->line(__('mail.invitation.ignore'));
    }

    /** Built from APP_URL, so a forged Host header cannot change where the link leads. */
    public function url(): string
    {
        return rtrim((string) config('app.url'), '/').URL::temporarySignedRoute(
            'invitation.show',
            $this->invitation->expires_at,
            ['token' => $this->token],
            absolute: false,
        );
    }
}
