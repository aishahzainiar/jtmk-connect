export const planStatuses = [
    'planned',
    'done',
    'postponed',
    'cancelled',
] as const;

export type PlanStatus = (typeof planStatuses)[number];

export type PlanDocument = {
    kind: 'proposal' | 'report';
    /** False for a meeting, for example, and for a cancelled program. */
    is_needed: boolean;
    has_hardcopy: boolean;
    file: {
        name: string;
        size: string;
        status: 'submitted' | 'verified' | 'returned';
        version: number;
        return_note: string | null;
        uploaded_by: string | null;
        uploaded_at: string;
        /** False when a browser can only download it. */
        opens: boolean;
    } | null;
};

/** See PlanFigures::row(). */
export type ActionPlan = {
    id: number;
    title: string;
    start_date: string;
    end_date: string;
    session: string | null;
    committee: string | null;
    kpi: string | null;
    budget: string | null;
    status: PlanStatus;
    postponed_to: string | null;
    note: string | null;
    /** The people in charge. */
    staff: { id: number; name: string }[];
    needs_proposal: boolean;
    needs_report: boolean;
    /** What the people in charge have to do now. */
    tasks: ('proposal' | 'report' | 'status')[];
    can_respond: boolean;
    documents: PlanDocument[];
};

/** See PlanFigures::summary(). */
export type PlanSummary = {
    total: number;
    statuses: Record<PlanStatus, number>;
    months: { month: string; statuses: Record<PlanStatus, number> }[];
    documents: {
        kind: 'proposal' | 'report';
        needed: number;
        verified: number;
        submitted: number;
        hardcopy: number;
    }[];
};

export type PlanReport = {
    year: number;
    department: string;
    made_by: string;
    made_at: string;
    summary: PlanSummary;
    plans: ActionPlan[];
};
