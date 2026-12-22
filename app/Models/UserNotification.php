<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One message for one user. Notifier writes them.
 *
 * @property int $id
 * @property int $user_id
 * @property string $type
 * @property int $subject_id A notice, an attendance record, an attendance report, a program, a room booking, or an announcement for ACTION_REQUIRED.
 * @property string $title
 * @property string|null $actor The name of the person who caused it.
 * @property CarbonImmutable|null $read_at
 * @property CarbonImmutable $created_at
 */
#[Fillable(['read_at'])]
class UserNotification extends Model
{
    /** For administrators: a notice waits to be published. */
    public const string NOTICE_WAITING = 'notice_waiting';

    /** For the author. */
    public const string NOTICE_PUBLISHED = 'notice_published';

    /** For the author: deleted by someone else before it was published. */
    public const string NOTICE_REFUSED = 'notice_refused';

    /** For everyone who may read it. */
    public const string NOTICE_NEW = 'notice_new';

    /** For the people who must act on an announcement. */
    public const string ACTION_REQUIRED = 'action_required';

    /** For Super Admins: an attendance record waits to be verified. */
    public const string ATTENDANCE_WAITING = 'attendance_waiting';

    /** For the person who added it. */
    public const string ATTENDANCE_VERIFIED = 'attendance_verified';

    /** For the person who added it: deleted by someone else before it was verified. */
    public const string ATTENDANCE_REFUSED = 'attendance_refused';

    /** For the head of department: an attendance report waits for a signature. */
    public const string REPORT_WAITING = 'report_waiting';

    /** For the person whose report it is, and the one who uploaded it. */
    public const string REPORT_SIGNED = 'report_signed';

    /** For the people in charge of a program in the action plan. */
    public const string PLAN_ASSIGNED = 'plan_assigned';

    /** For Super Admins: a proposal or report waits to be verified. */
    public const string PLAN_SUBMITTED = 'plan_submitted';

    /** For the people in charge. */
    public const string PLAN_VERIFIED = 'plan_verified';

    /** For the people in charge: a new file is needed. */
    public const string PLAN_RETURNED = 'plan_returned';

    /** For Super Admins: a program took place, has a new date or was cancelled. */
    public const string PLAN_PROGRESS = 'plan_progress';

    /** For the people who approve bookings: someone applied for a room. */
    public const string BOOKING_WAITING = 'booking_waiting';

    /** For the applicant. */
    public const string BOOKING_APPROVED = 'booking_approved';

    /** For the applicant: refused, and deleted. */
    public const string BOOKING_REFUSED = 'booking_refused';

    /** Everything about a room booking. */
    public const array BOOKING_TYPES = [self::BOOKING_WAITING, self::BOOKING_APPROVED, self::BOOKING_REFUSED];

    /** Everything about a program. */
    public const array PLAN_TYPES = [self::PLAN_ASSIGNED, self::PLAN_SUBMITTED, self::PLAN_VERIFIED, self::PLAN_RETURNED, self::PLAN_PROGRESS];

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    /** @param  Builder<$this>  $query */
    #[Scope]
    protected function unread(Builder $query): void
    {
        $query->whereNull('read_at');
    }

    /**
     * The text itself is put together in the browser, in the language of the reader.
     *
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'title' => $this->title,
            'actor' => $this->actor,
            'is_read' => $this->read_at !== null,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
