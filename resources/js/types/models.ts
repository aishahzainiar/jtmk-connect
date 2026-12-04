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

export type AttendanceStatus = 'confirmed' | 'pending' | 'cancelled';

/** See AttendanceViewer::record(). Leave types are already masked by the server. */
export type AttendanceRecord = {
    staff_name: string;
    position: string | null;
    category: Category;
    start_date: string;
    end_date: string;
    start_time: string | null;
    end_time: string | null;
    details: string | null;
    status: AttendanceStatus;
};

/** A staff member who can be linked to an account. */
export type StaffOption = { id: number; name: string; email: string | null };

export type Visibility = 'all_staff' | 'admin_only' | 'super_admin_only';
