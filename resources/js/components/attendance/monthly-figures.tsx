import { BarList } from '@/components/bar-list';
import { DataTable, type Column } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PersonCell } from '@/components/person-cell';
import { Section } from '@/components/section';
import { StatusChart } from '@/components/status-chart';
import {
    formatDate,
    formatDay,
    formatMonth,
    formatShortMonth,
    weekdays,
} from '@/lib/dates';
import { t } from '@/lib/i18n';

/** In staff days: one person on one working day. */
type Count = { present: number; leave: number; movement: number };

type StaffFigures = {
    id: number;
    name: string;
    leave: number;
    movement: number;
    reasons: { name: string; days: number }[];
};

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

const awayOf = ({ leave, movement }: Omit<Count, 'present'>) =>
    leave + movement;

/** How much of the staff days was spent away, or at the office, with one decimal. */
const percent = (part: number, count: Count) =>
    Math.round((part / Math.max(1, count.present + awayOf(count))) * 1000) / 10;

const number = (value: number) => value.toLocaleString('en-MY');

const staffColumns: Column<StaffFigures>[] = [
    {
        header: t('attendance.staff'),
        primary: true,
        cell: (row) => <PersonCell name={row.name} />,
    },
    {
        header: t('dashboard.series.leave'),
        className: 'tabular-nums',
        cell: (row) => t('common.days', { count: row.leave }),
    },
    {
        header: t('dashboard.series.movement'),
        className: 'tabular-nums',
        cell: (row) => t('common.days', { count: row.movement }),
    },
    {
        header: t('attendance.total'),
        className: 'font-medium tabular-nums',
        cell: (row) => t('common.days', { count: awayOf(row) }),
    },
    {
        header: t('attendance.reasons'),
        cell: (row) =>
            row.reasons.map(({ name, days }) => `${name} (${days})`).join(', '),
    },
];

function Tiles({ month, figures }: { month: string; figures: Monthly }) {
    const { daily, trend } = figures;
    const current = trend.find((row) => row.month === month);
    const previous = trend[trend.length - 2];

    if (!current) {
        return null;
    }

    const busiest = daily.reduce((a, b) => (awayOf(b) > awayOf(a) ? b : a));
    const tiles = [
        {
            label: t('attendance.rate'),
            value: `${percent(current.present, current)}%`,
            note:
                previous &&
                t('attendance.rate_before', {
                    month: formatMonth(previous.month),
                    rate: percent(previous.present, previous),
                }),
        },
        { label: t('reports.working_days'), value: number(daily.length) },
        {
            label: t('dashboard.series.leave'),
            value: number(current.leave),
            note: t('attendance.staff_days'),
        },
        {
            label: t('dashboard.series.movement'),
            value: number(current.movement),
            note: t('attendance.staff_days'),
        },
        {
            label: t('attendance.average_away'),
            value: number(
                Math.round((awayOf(current) / daily.length) * 10) / 10,
            ),
            note: t('attendance.people_a_day'),
        },
        {
            label: t('attendance.busiest'),
            value: awayOf(busiest) === 0 ? '–' : number(awayOf(busiest)),
            note:
                awayOf(busiest) === 0
                    ? undefined
                    : t('attendance.people_on', {
                          date: formatDate(busiest.date),
                      }),
        },
    ];

    return (
        <div className="space-y-3">
            <dl className="grid grid-cols-2 gap-3 md:grid-cols-3 2xl:grid-cols-6">
                {tiles.map(({ label, value, note }) => (
                    <div key={label} className="rounded-lg border bg-card p-4">
                        <dt className="text-sm text-muted-foreground">
                            {label}
                        </dt>
                        <dd className="text-3xl font-semibold tracking-tight text-navy">
                            {value}
                        </dd>
                        {note && (
                            <dd className="text-sm text-muted-foreground">
                                {note}
                            </dd>
                        )}
                    </div>
                ))}
            </dl>
            <p className="max-w-prose text-sm text-muted-foreground">
                {t('attendance.figures_note')}
            </p>
        </div>
    );
}

/** The graphs of one month. Everything is counted on the server, from verified records only. */
export function MonthlyFigures({
    month,
    figures,
}: {
    month: string;
    figures: Monthly;
}) {
    const { daily, trend, categories, units, staff } = figures;
    const title = t('attendance.trend_title', { month: formatMonth(month) });

    if (daily.length === 0) {
        return <EmptyState title={t('attendance.trend_empty')} hint="" />;
    }

    return (
        <div className="space-y-8">
            <Tiles month={month} figures={figures} />

            <Section title={title}>
                <StatusChart
                    caption={title}
                    firstColumn={t('common.date')}
                    rows={daily.map((row) => ({
                        ...row,
                        tick: formatDay(row.date),
                        label: formatDate(row.date),
                    }))}
                />
            </Section>

            <div className="grid gap-8 lg:grid-cols-2 lg:gap-6">
                <Section title={t('attendance.by_category')}>
                    {categories.length === 0 ? (
                        <EmptyState
                            title={t('attendance.nobody_away')}
                            hint=""
                        />
                    ) : (
                        <BarList
                            items={categories.map(({ name, days, people }) => ({
                                name,
                                value: days,
                                text: t('common.days', { count: days }),
                                note: t('attendance.people', { count: people }),
                            }))}
                        />
                    )}
                </Section>
                <Section title={t('attendance.by_unit')}>
                    <BarList
                        items={units.map((unit) => {
                            const rate = percent(awayOf(unit), unit);

                            return {
                                name: unit.name,
                                value: rate,
                                text: `${rate}%`,
                                note: t('attendance.unit_note', {
                                    leave: unit.leave,
                                    movement: unit.movement,
                                }),
                            };
                        })}
                    />
                </Section>
                <Section title={t('attendance.by_weekday')}>
                    <StatusChart
                        caption={t('attendance.by_weekday')}
                        firstColumn={t('attendance.weekday')}
                        rows={figures.weekdays.map((row) => ({
                            ...row,
                            tick: weekdays[row.weekday - 1],
                            label: weekdays[row.weekday - 1],
                        }))}
                    />
                </Section>
                <Section title={t('attendance.by_month')}>
                    {trend.length < 2 ? (
                        <EmptyState
                            title={t('attendance.by_month_empty')}
                            hint={t('attendance.by_month_hint')}
                        />
                    ) : (
                        <StatusChart
                            caption={t('attendance.by_month')}
                            firstColumn={t('common.month')}
                            rows={trend.map((row) => ({
                                ...row,
                                tick: formatShortMonth(row.month),
                                label: formatMonth(row.month),
                            }))}
                        />
                    )}
                </Section>
            </div>

            {staff && (
                <Section title={t('attendance.by_staff')}>
                    <p className="text-sm text-muted-foreground">
                        {t('attendance.by_staff_note')}
                    </p>
                    <DataTable
                        caption={t('attendance.by_staff')}
                        columns={staffColumns}
                        rows={staff}
                        empty={t('attendance.nobody_away')}
                    />
                </Section>
            )}
        </div>
    );
}
