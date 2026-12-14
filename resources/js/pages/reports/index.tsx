import { Head } from '@inertiajs/react';
import { StaffSummary } from '@/components/attendance/staff-summary';
import { BarList } from '@/components/bar-list';
import { DateFilter, FilterBar } from '@/components/filters';
import { Section } from '@/components/section';
import { StatusChart } from '@/components/status-chart';
import { useFilters } from '@/hooks/use-filters';
import type { StaffFigures } from '@/lib/attendance-figures';
import { formatMonth, formatShortMonth } from '@/lib/dates';
import { t } from '@/lib/i18n';
import reports from '@/routes/reports';

type Summary = {
    month: string;
    working_days: number;
    present: number;
    leave: number;
    movement: number;
    pending: number;
};

type Props = {
    month: string;
    summary: Summary;
    categories: { name: string; colour: string; days: number }[];
    trend: Summary[];
    /** Everybody who was away this month. */
    staff: StaffFigures[];
};

export default function ReportsIndex({
    month,
    summary,
    categories,
    trend,
    staff,
}: Props) {
    const { apply } = useFilters(reports.index.url(), { month });
    const figures = [
        { label: t('reports.working_days'), value: summary.working_days },
        { label: t('dashboard.series.present'), value: summary.present },
        { label: t('dashboard.series.leave'), value: summary.leave },
        { label: t('dashboard.series.movement'), value: summary.movement },
        { label: t('dashboard.series.pending'), value: summary.pending },
    ];

    return (
        <div className="space-y-8">
            <Head title={t('nav.reports')} />
            <div className="flex flex-wrap items-end justify-between gap-4">
                <h2 className="text-xl font-semibold tracking-tight text-navy">
                    {formatMonth(month)}
                </h2>
                <FilterBar>
                    <DateFilter
                        type="month"
                        value={month}
                        onChange={(value) => apply({ month: value })}
                    />
                </FilterBar>
            </div>

            <div className="space-y-3">
                <dl className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    {figures.map(({ label, value }) => (
                        <div
                            key={label}
                            className="rounded-lg border bg-card p-4"
                        >
                            <dt className="text-sm text-muted-foreground">
                                {label}
                            </dt>
                            <dd className="text-3xl font-semibold tracking-tight text-navy">
                                {value.toLocaleString('en-MY')}
                            </dd>
                        </div>
                    ))}
                </dl>
                <p className="max-w-prose text-sm text-muted-foreground">
                    {t('reports.note')}
                </p>
            </div>

            <div className="grid gap-8 lg:grid-cols-2 lg:gap-6">
                <Section title={t('reports.by_category')}>
                    <BarList
                        items={categories.map(({ name, days }) => ({
                            name,
                            value: days,
                        }))}
                    />
                </Section>
                <Section title={t('reports.trend')}>
                    <StatusChart
                        caption={t('reports.trend')}
                        firstColumn={t('common.month')}
                        rows={trend.map((row) => ({
                            ...row,
                            tick: formatShortMonth(row.month),
                            label: formatMonth(row.month),
                        }))}
                    />
                </Section>
            </div>

            <StaffSummary staff={staff} />
        </div>
    );
}

ReportsIndex.layout = { title: t('nav.reports') };
