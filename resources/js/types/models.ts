/** A Laravel paginator as sent through Inertia. */
export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type Category = { code: string; name: string; colour: string };

/** See AttendanceViewer::record(). Leave types are already masked by the server. */
export type AttendanceRecord = {
    id: number;
    staff_name: string;
    position: string | null;
    category: Category;
    start_date: string;
    end_date: string;
    start_time: string | null;
    end_time: string | null;
    details: string | null;
};

/** A staff member who can be linked to an account. */
export type StaffOption = { id: number; name: string; email: string | null };

export type Visibility = 'all_staff' | 'admin_only' | 'super_admin_only';

/** See UserNotification. */
export type NotificationItem = {
    id: number;
    type:
        | 'notice_waiting'
        | 'notice_published'
        | 'notice_refused'
        | 'notice_new'
        | 'action_required'
        | 'attendance_waiting'
        | 'attendance_verified'
        | 'attendance_refused'
        | 'report_waiting'
        | 'report_signed'
        | 'plan_assigned'
        | 'plan_submitted'
        | 'plan_verified'
        | 'plan_returned'
        | 'plan_progress'
        | 'booking_waiting'
        | 'booking_approved'
        | 'booking_refused';
    title: string;
    actor: string | null;
    is_read: boolean;
    created_at: string;
};

export type NotificationSummary = {
    unread: number;
    /** Notices that this user can publish. */
    waiting: number;
    /** Attendance records that this user can verify. */
    waiting_attendance: number;
    /** Attendance reports that this user can sign. */
    waiting_reports: number;
    /** Proposals and reports of programs that this user can verify. */
    waiting_plans: number;
    /** Room booking applications that this user can approve. */
    waiting_bookings: number;
    /** Programs for which this user has to do something. */
    plan_tasks: number;
    latest: NotificationItem[];
};
