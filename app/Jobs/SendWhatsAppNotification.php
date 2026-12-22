<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\WhatsApp;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Sends one in-app notification to the WhatsApp of the users who received it.
 * Dispatched after the change is committed, so nothing goes out for a change that was rolled back.
 */
class SendWhatsAppNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    /**
     * @param  list<int>  $userIds
     */
    public function __construct(
        public array $userIds,
        public string $type,
        public string $title,
        public ?string $actor,
    ) {
        $this->afterCommit();
    }

    public function handle(WhatsApp $whatsApp): void
    {
        if (! $whatsApp->enabled()) {
            return;
        }

        $phones = [];

        $users = User::query()->whereKey($this->userIds)->where('is_active', true)->where('whatsapp_notifications', true)
            ->with('staff:id,phone')->get();

        foreach ($users as $user) {
            $phone = WhatsApp::normalise($user->staff?->phone);

            if ($phone !== null) {
                $phones[] = $phone;
            }
        }

        $whatsApp->send($phones, $this->message());
    }

    public function message(): string
    {
        $locale = config('app.locale');

        $lines = [
            '*'.config('app.name').'*',
            __("ui.notifications.type.{$this->type}", [], $locale),
            '*'.$this->title.'*',
        ];

        if ($this->actor !== null) {
            $lines[] = __('ui.notifications.whatsapp_by', ['name' => $this->actor], $locale);
        }

        return implode("\n", [...$lines, '', route('notifications.index')]);
    }
}
