<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PlanDocumentKind;
use App\Enums\PlanDocumentStatus;
use App\Enums\PublicationStatus;
use App\Enums\RecordStatus;
use App\Jobs\SendWhatsAppNotification;
use App\Models\ActionPlan;
use App\Models\ActionPlanDocument;
use App\Models\Announcement;
use App\Models\AttendanceRecord;
use App\Models\AttendanceReport;
use App\Models\Notice;
use App\Models\RoomBooking;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Tells users what happened. Nobody is told about what they did themselves.
 * Call it inside the transaction of the change.
 */
class Notifier
{
    private const int KEEP_DAYS = 90;

    /** How many are listed under the bell. */
    private const int LATEST = 6;

    public function noticeWaiting(Notice $notice): void
    {
        // It may have been on the board before.
        $this->forget($notice->id, [UserNotification::NOTICE_WAITING, UserNotification::NOTICE_PUBLISHED, UserNotification::NOTICE_NEW]);
        $this->send(UserNotification::NOTICE_WAITING, $notice->id, $notice->title, $this->users()->filter(fn (User $user): bool => $user->can('publish', $notice)));
    }

    public function noticePublished(Notice $notice): void
    {
        $this->forget($notice->id, [UserNotification::NOTICE_WAITING]);
        [$author, $readers] = $this->users()->partition(fn (User $user): bool => $user->id === $notice->author_id);

        $this->send(UserNotification::NOTICE_PUBLISHED, $notice->id, $notice->title, $author);
        $this->send(UserNotification::NOTICE_NEW, $notice->id, $notice->title, $readers->filter(fn (User $user): bool => $user->can('view', $notice)));
    }

    public function noticeDeleted(Notice $notice): void
    {
        $this->forget($notice->id, [UserNotification::NOTICE_WAITING, UserNotification::NOTICE_PUBLISHED, UserNotification::NOTICE_NEW]);

        if ($notice->status === PublicationStatus::Draft) {
            $this->send(UserNotification::NOTICE_REFUSED, $notice->id, $notice->title, $this->users()->where('id', $notice->author_id));
        }
    }

    /** For a new announcement and after a change: only people who were not told yet receive it. */
    public function actionRequired(Announcement $announcement): void
    {
        $people = match ($announcement->action_for) {
            'all' => $this->users()->filter(fn (User $user): bool => $user->staff_id !== null),
            'selected' => $this->users()->whereIn('staff_id', $announcement->staff()->pluck('staff.id')),
            default => new Collection,
        };

        $told = fn () => UserNotification::query()->where('type', UserNotification::ACTION_REQUIRED)->where('subject_id', $announcement->id);
        $told()->whereNotIn('user_id', $people->pluck('id'))->delete();
        $told()->update(['title' => Str::limit($announcement->title, 250)]);

        $this->send(UserNotification::ACTION_REQUIRED, $announcement->id, $announcement->title, $people->whereNotIn('id', $told()->pluck('user_id')));
    }

    public function announcementDeleted(Announcement $announcement): void
    {
        $this->forget($announcement->id, [UserNotification::ACTION_REQUIRED]);
    }

    public function attendanceWaiting(AttendanceRecord $record): void
    {
        $this->send(UserNotification::ATTENDANCE_WAITING, $record->id, $record->staff->full_name.': '.$record->label(), $this->users()->filter(fn (User $user): bool => $user->can('verify', $record)));
    }

    public function attendanceVerified(AttendanceRecord $record): void
    {
        $this->forget($record->id, [UserNotification::ATTENDANCE_WAITING]);
        $this->send(UserNotification::ATTENDANCE_VERIFIED, $record->id, $record->label(), $this->users()->where('id', $record->created_by));
    }

    public function attendanceDeleted(AttendanceRecord $record): void
    {
        $this->forget($record->id, [UserNotification::ATTENDANCE_WAITING, UserNotification::ATTENDANCE_VERIFIED]);

        if ($record->status === RecordStatus::Pending) {
            $this->send(UserNotification::ATTENDANCE_REFUSED, $record->id, $record->label(), $this->users()->where('id', $record->created_by));
        }
    }

    /** For a new report, and after a change that needs a new signature. */
    public function reportWaiting(AttendanceReport $report): void
    {
        $this->reportDeleted($report);
        $this->send(UserNotification::REPORT_WAITING, $report->id, $report->label(), $this->users()->filter(fn (User $user): bool => $user->can('sign', $report)));
    }

    public function reportSigned(AttendanceReport $report): void
    {
        $this->reportDeleted($report);
        $this->send(UserNotification::REPORT_SIGNED, $report->id, $report->label(), $this->users()->filter(fn (User $user): bool => $user->staff_id === $report->staff_id || $user->id === $report->uploaded_by));
    }

    public function reportDeleted(AttendanceReport $report): void
    {
        $this->forget($report->id, [UserNotification::REPORT_WAITING, UserNotification::REPORT_SIGNED]);
    }

    /** @param  list<int>  $staffIds  The people who are new on this program. */
    public function planAssigned(ActionPlan $plan, array $staffIds): void
    {
        $this->send(UserNotification::PLAN_ASSIGNED, $plan->id, $plan->title, $this->users()->whereIn('staff_id', $staffIds));
    }

    /** @param  list<int>  $staffIds  The people who were taken off this program. They cannot open it any more. */
    public function planLeft(ActionPlan $plan, array $staffIds): void
    {
        UserNotification::query()->where('subject_id', $plan->id)
            ->whereIn('type', [UserNotification::PLAN_ASSIGNED, UserNotification::PLAN_VERIFIED, UserNotification::PLAN_RETURNED])
            ->whereIn('user_id', User::query()->whereIn('staff_id', $staffIds)->select('id'))
            ->delete();
    }

    public function planSubmitted(ActionPlan $plan, PlanDocumentKind $kind): void
    {
        $this->send(UserNotification::PLAN_SUBMITTED, $plan->id, $kind->label().': '.$plan->title, $this->users()->filter(fn (User $user): bool => $user->can('update', $plan)));
    }

    public function planReviewed(ActionPlan $plan, PlanDocumentKind $kind, bool $isVerified): void
    {
        // The other document of this program may still wait, so only this one goes.
        UserNotification::query()->where('subject_id', $plan->id)->where('type', UserNotification::PLAN_SUBMITTED)->where('title', Str::limit($kind->label().': '.$plan->title, 250))->delete();
        $this->send($isVerified ? UserNotification::PLAN_VERIFIED : UserNotification::PLAN_RETURNED, $plan->id, $kind->label().': '.$plan->title, $this->users()->whereIn('staff_id', $plan->staff->modelKeys()));
    }

    public function planProgress(ActionPlan $plan): void
    {
        $this->forget($plan->id, [UserNotification::PLAN_PROGRESS]);
        $this->send(UserNotification::PLAN_PROGRESS, $plan->id, __("ui.action_plans.status.{$plan->status->value}").': '.$plan->title, $this->users()->filter(fn (User $user): bool => $user->can('update', $plan)));
    }

    public function planDeleted(ActionPlan $plan): void
    {
        $this->forget($plan->id, UserNotification::PLAN_TYPES);
    }

    public function bookingWaiting(RoomBooking $booking): void
    {
        $this->forget($booking->id, UserNotification::BOOKING_TYPES);
        $this->send(UserNotification::BOOKING_WAITING, $booking->id, $booking->label().': '.$booking->purpose, $this->users()->filter(fn (User $user): bool => $user->can('decide', RoomBooking::class)));
    }

    public function bookingApproved(RoomBooking $booking): void
    {
        $this->forget($booking->id, UserNotification::BOOKING_TYPES);
        $this->send(UserNotification::BOOKING_APPROVED, $booking->id, $booking->label().': '.$booking->purpose, $this->users()->where('id', $booking->requested_by));
    }

    /** An application that is deleted by somebody else was refused. */
    public function bookingDeleted(RoomBooking $booking, bool $wasPending): void
    {
        $this->forget($booking->id, UserNotification::BOOKING_TYPES);

        if ($wasPending) {
            $this->send(UserNotification::BOOKING_REFUSED, $booking->id, $booking->label().': '.$booking->purpose, $this->users()->where('id', $booking->requested_by));
        }
    }

    /**
     * What the bell shows.
     *
     * @return array{unread: int, waiting: int, waiting_attendance: int, waiting_reports: int, waiting_plans: int, waiting_bookings: int, plan_tasks: int, latest: list<array<string, mixed>>}
     */
    public function summaryFor(User $user): array
    {
        $mine = fn () => UserNotification::query()->where('user_id', $user->id);

        return [
            'unread' => $mine()->unread()->count(),
            // Notices that this user can publish. They stay here until someone decides.
            'waiting' => $user->can('notices.manage') ? Notice::query()->visibleTo($user)->where('status', PublicationStatus::Draft)->count() : 0,
            // Attendance records that this user can verify.
            'waiting_attendance' => $user->can('attendance.verify') ? AttendanceRecord::query()->waiting()->count() : 0,
            // Attendance reports that this user can sign.
            'waiting_reports' => $user->can('sign', new AttendanceReport) ? AttendanceReport::query()->whereNull('signed_at')->count() : 0,
            // Proposals and reports of programs that this user can verify.
            'waiting_plans' => $user->can('action-plans.manage') ? ActionPlanDocument::query()->where('status', PlanDocumentStatus::Submitted)->has('plan')->count() : 0,
            // Room bookings that this user can approve.
            'waiting_bookings' => $user->can('decide', RoomBooking::class) ? RoomBooking::query()->where('status', BookingStatus::Pending)->count() : 0,
            'plan_tasks' => $this->planTasks($user),
            'latest' => array_values($mine()->latest('id')->limit(self::LATEST)->get()->map(fn (UserNotification $item): array => $item->summary())->all()),
        ];
    }

    /** The programs that this user is in charge of and has to do something for. */
    private function planTasks(User $user): int
    {
        if ($user->staff_id === null || ! $user->can('action-plans.view')) {
            return 0;
        }

        return ActionPlan::query()->with('documents')
            ->whereHas('staff', fn ($staff) => $staff->whereKey($user->staff_id)->active())
            ->get()->filter(fn (ActionPlan $plan): bool => $plan->tasks() !== [])->count();
    }

    /**
     * @return Collection<int, User>
     */
    private function users(): Collection
    {
        return User::query()->where('is_active', true)->with(['roles', 'permissions'])->get()->toBase();
    }

    /**
     * @param  list<string>  $types
     */
    private function forget(int $subjectId, array $types): void
    {
        UserNotification::query()->where('subject_id', $subjectId)->whereIn('type', $types)->delete();
    }

    /**
     * @param  Collection<int, User>  $users
     */
    private function send(string $type, int $subjectId, string $title, Collection $users): void
    {
        $actor = Auth::user();
        $rows = $users->reject(fn (User $user): bool => $user->id === $actor?->id)->map(fn (User $user): array => [
            'user_id' => $user->id, 'type' => $type, 'subject_id' => $subjectId, 'title' => Str::limit($title, 250),
            'actor' => $actor?->name, 'created_at' => now(),
        ])->values()->all();

        // One query for everyone.
        UserNotification::query()->insert($rows);

        if ($rows !== []) {
            SendWhatsAppNotification::dispatch(array_column($rows, 'user_id'), $type, Str::limit($title, 250), $actor?->name);
        }

        UserNotification::query()->where('created_at', '<', now()->subDays(self::KEEP_DAYS))->delete();
    }
}
