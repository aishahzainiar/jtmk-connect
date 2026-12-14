/** In staff days: one person on one working day. */
export type Count = { present: number; leave: number; movement: number };

export type StaffFigures = {
    id: number;
    name: string;
    leave: number;
    movement: number;
    reasons: { name: string; days: number }[];
};

/** See MonthlyFigures on the server. */
export type Monthly = {
    /** Every working day of the month, up to today. */
    daily: (Count & { date: string })[];
    /** This month and up to five before it, from the first record. */
    trend: (Count & { month: string })[];
    /** The average for each day of the week. Monday is 1. */
    weekdays: (Count & { weekday: number })[];
    categories: { name: string; days: number; people: number }[];
    units: (Count & { name: string })[];
    /** Null for people who do not manage attendance. */
    staff: StaffFigures[] | null;
};

export const awayOf = ({ leave, movement }: Omit<Count, 'present'>) =>
    leave + movement;

/** How much of the staff days was spent away, or at the office, with one decimal. */
export const percent = (part: number, count: Count) =>
    Math.round((part / Math.max(1, count.present + awayOf(count))) * 1000) / 10;

/** The people away on a working day, with one decimal. */
export const averageAway = (count: Count, days: number) =>
    Math.round((awayOf(count) / days) * 10) / 10;

export const busiestDay = (daily: Monthly['daily']) =>
    daily.reduce((a, b) => (awayOf(b) > awayOf(a) ? b : a));

export const reasonsOf = ({ reasons }: StaffFigures) =>
    reasons.map(({ name, days }) => `${name} (${days})`).join(', ');
