<?php

namespace App\Support;

use App\Enums\AuditEvent;
use App\Models\Invitation;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes to the audit log. Values are passed in explicitly, so passwords and
 * tokens can never be recorded by accident.
 */
class Audit
{
    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     * @param  User|null  $by  Defaults to the signed-in user, or nobody for Artisan commands.
     */
    public static function record(AuditEvent $event, ?Model $subject = null, array $old = [], array $new = [], ?User $by = null): void
    {
        $label = match (true) {
            $subject instanceof User => $subject->name,
            $subject instanceof Invitation => $subject->email,
            $subject instanceof Staff => $subject->full_name,
            default => null,
        };

        $log = activity()->event($event->value)->withProperties(['subject' => $label])->causedBy($by);

        if ($subject !== null) {
            $log->performedOn($subject);
        }

        if ($old !== [] || $new !== []) {
            $log->withChanges(['old' => $old, 'attributes' => $new]);
        }

        $log->log($event->value);
    }
}
