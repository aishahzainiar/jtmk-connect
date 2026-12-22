<?php

namespace App\Support;

use App\Enums\AuditEvent;
use App\Models\ActionPlan;
use App\Models\Announcement;
use App\Models\AttendanceRecord;
use App\Models\AttendanceReport;
use App\Models\CalendarEvent;
use App\Models\Contact;
use App\Models\Document;
use App\Models\DocumentLink;
use App\Models\InfoArticle;
use App\Models\Invitation;
use App\Models\Notice;
use App\Models\Room;
use App\Models\RoomBooking;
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
            $subject instanceof CalendarEvent, $subject instanceof Announcement, $subject instanceof Notice, $subject instanceof InfoArticle, $subject instanceof Document, $subject instanceof DocumentLink, $subject instanceof ActionPlan => $subject->title,
            $subject instanceof AttendanceReport, $subject instanceof RoomBooking => $subject->label(),
            $subject instanceof AttendanceRecord => $subject->staff->full_name,
            $subject instanceof Contact, $subject instanceof Room => $subject->name,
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
