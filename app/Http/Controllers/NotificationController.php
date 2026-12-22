<?php

namespace App\Http\Controllers;

use App\Models\ActionPlan;
use App\Models\Announcement;
use App\Models\AnnouncementFile;
use App\Models\AttendanceRecord;
use App\Models\RoomBooking;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\Notifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Number;
use Inertia\Inertia;
use Inertia\Response;

/** Every user sees and changes only their own notifications. */
class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $page = UserNotification::query()->where('user_id', $this->user($request)->id)->latest('id')->paginate(20);

        // Staff cannot open the page of announcements, so the text is shown here.
        $announcements = Announcement::query()->with('files')
            ->whereIn('id', $page->getCollection()->where('type', UserNotification::ACTION_REQUIRED)->pluck('subject_id'))
            ->get()->keyBy('id');

        return Inertia::render('notifications', [
            'items' => $page->through(function (UserNotification $item) use ($announcements): array {
                $announcement = $item->type === UserNotification::ACTION_REQUIRED ? $announcements->get($item->subject_id) : null;

                return [...$item->summary(), 'announcement' => $announcement === null ? null : [
                    'date' => $announcement->announcement_date->toDateString(),
                    'body' => $announcement->body,
                    'files' => $announcement->files->map(fn (AnnouncementFile $file): array => [
                        'id' => $file->id, 'name' => $file->original_name, 'size' => Number::fileSize($file->size_bytes), 'url' => route('announcements.file', $file),
                    ]),
                ]];
            }),
        ]);
    }

    /** The bell asks for this every minute. */
    public function summary(Request $request, Notifier $notifier): JsonResponse
    {
        return response()->json($notifier->summaryFor($this->user($request)));
    }

    /** Marks one as read and goes to what it is about. */
    public function open(Request $request, int $notification): RedirectResponse
    {
        $item = UserNotification::query()->where('user_id', $this->user($request)->id)->findOrFail($notification);
        $item->update(['read_at' => $item->read_at ?? now()]);

        if (in_array($item->type, UserNotification::PLAN_TYPES, true)) {
            $plan = ActionPlan::query()->find($item->subject_id);

            return to_route('action-plans.index', $plan === null ? [] : ['year' => $plan->start_date->year, 'search' => $plan->title]);
        }

        if (in_array($item->type, UserNotification::BOOKING_TYPES, true)) {
            $booking = RoomBooking::query()->find($item->subject_id);

            return to_route('bookings.index', $booking === null ? [] : ['room' => $booking->room_id, 'week' => $booking->date->startOfWeek()->toDateString()]);
        }

        return match ($item->type) {
            UserNotification::ACTION_REQUIRED, UserNotification::NOTICE_REFUSED, UserNotification::ATTENDANCE_REFUSED => to_route('notifications.index'),
            UserNotification::REPORT_WAITING, UserNotification::REPORT_SIGNED => to_route('attendance-reports.index'),
            UserNotification::ATTENDANCE_WAITING => to_route('attendance.index'),
            // The list shows one day, so go to the day of the record.
            UserNotification::ATTENDANCE_VERIFIED => to_route('attendance.index', array_filter(['date' => AttendanceRecord::query()->find($item->subject_id)?->start_date->toDateString()])),
            default => to_route('notices.index'),
        };
    }

    public function readAll(Request $request): RedirectResponse
    {
        UserNotification::query()->where('user_id', $this->user($request)->id)->unread()->update(['read_at' => now()]);

        return back(fallback: route('notifications.index'));
    }

    private function user(Request $request): User
    {
        return $request->user() ?? abort(401);
    }
}
