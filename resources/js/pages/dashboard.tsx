import { Head, Link } from '@inertiajs/react';
import { CalendarOff, CircleAlert, FileText, Pin } from 'lucide-react';
import type { ReactNode } from 'react';
import { AttendanceTable } from '@/components/attendance-table';
import { ToneBadge, VisibilityBadge } from '@/components/badges';
import { EmptyState } from '@/components/empty-state';
import { DateFilter, FilterBar, SelectFilter } from '@/components/filters';
import { Section } from '@/components/section';
import { StatusChart } from '@/components/status-chart';
import { useFilters } from '@/hooks/use-filters';
import { formatDate, formatDay, formatLongDate } from '@/lib/dates';
import { t } from '@/lib/i18n';
import { dashboard } from '@/routes';
import attendance from '@/routes/attendance';
import calendar from '@/routes/calendar';
import info from '@/routes/info';
import notices from '@/routes/notices';
import type { AttendanceRecord, Category, Visibility } from '@/types';

type Props = {
    filters: { date: string; category: string | null };
    isWorkingDay: boolean;
    isFuture: boolean;
    cards: { key: string; label: string; count: number; colour: string }[];
    categories: Category[];
    movements: AttendanceRecord[];
    daily: {
        date: string;
        present: number;
        leave: number;
        movement: number;
        pending: number;
    }[];
    notices: {
        title: string;
        priority: 'high' | 'normal' | 'low';
        is_pinned: boolean;
        expires_at: string | null;
    }[];
    events: {
        title: string;
        date: string;
        time: string | null;
        location: string | null;
    }[];
    documents: { title: string; extension: string; visibility: Visibility }[];
};

function ViewAll({
    href,
    title,
}: {
    href: { url: string; method: 'get' };
    title: string;
}) {
    return (
        <Link
            href={href}
            className="flex min-h-11 items-center text-sm font-medium text-primary hover:underline md:min-h-9"
            aria-label={`${t('common.view_all')}: ${title}`}
        >
            {t('common.view_all')}
        </Link>
    );
}

function FeedList({
    title,
    href,
    children,
}: {
    title: string;
    href: { url: string; method: 'get' };
    children: ReactNode[];
}) {
    return (
        <Section title={title} action={<ViewAll href={href} title={title} />}>
            {children.length === 0 ? (
                <p className="rounded-lg border bg-card p-4 text-sm text-muted-foreground">
                    {t('dashboard.nothing')}
                </p>
            ) : (
                <ul className="divide-y rounded-lg border bg-card">
                    {children}
                </ul>
            )}
        </Section>
    );
}

function StatusCards({
    cards,
    isFuture,
    busy,
}: Pick<Props, 'cards' | 'isFuture'> & { busy: boolean }) {
    const pending = cards.find((card) => card.key === 'pending')?.count ?? 0;

    return (
        <div className="space-y-3">
            <ul
                aria-busy={busy}
                className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5"
            >
                {cards.map((card) => (
                    <li
                        key={card.key}
                        className="rounded-lg border bg-card p-3 md:p-4"
                    >
                        <p className="text-2xl font-semibold tracking-tight text-navy md:text-3xl">
                            {card.count}
                        </p>
                        <p className="mt-1 flex items-start gap-2 text-sm text-muted-foreground">
                            <span
                                className="mt-1.5 size-2 shrink-0 rounded-full"
                                style={{ backgroundColor: card.colour }}
                                aria-hidden="true"
                            />
                            {card.key === 'present' && isFuture
                                ? t('dashboard.expected')
                                : card.label}
                        </p>
                    </li>
                ))}
            </ul>
            {pending > 0 && (
                <p className="flex items-start gap-2 text-sm text-warning">
                    <CircleAlert
                        className="mt-0.5 size-4 shrink-0"
                        aria-hidden="true"
                    />
                    {t('dashboard.pending_alert', { count: pending })}
                </p>
            )}
        </div>
    );
}

export default function Dashboard(props: Props) {
    const { filters } = props;
    const { apply, busy } = useFilters(dashboard.url(), filters);

    return (
        <div className="space-y-8">
            <Head title={t('nav.dashboard')} />

            <div className="flex flex-wrap items-end justify-between gap-4">
                <h2 className="text-xl font-semibold tracking-tight text-navy">
                    {formatLongDate(filters.date)}
                </h2>
                <FilterBar>
                    <DateFilter
                        value={filters.date}
                        onChange={(date) => apply({ date })}
                    />
                    <SelectFilter
                        label={t('common.category')}
                        value={filters.category}
                        options={props.categories.map((category) => ({
                            value: category.code,
                            label: category.name,
                        }))}
                        onChange={(category) => apply({ category })}
                    />
                </FilterBar>
            </div>

            {props.isWorkingDay ? (
                <StatusCards
                    cards={props.cards}
                    isFuture={props.isFuture}
                    busy={busy}
                />
            ) : (
                <div className="flex items-start gap-3 rounded-lg border bg-card p-4">
                    <CalendarOff
                        className="mt-0.5 size-5 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <div>
                        <p className="font-medium">
                            {t('dashboard.non_working')}
                        </p>
                        <p className="text-sm text-muted-foreground">
                            {t('dashboard.non_working_hint')}
                        </p>
                    </div>
                </div>
            )}

            <Section
                title={t('dashboard.movements')}
                action={
                    <ViewAll
                        title={t('dashboard.movements')}
                        href={attendance.index({
                            query: { date: filters.date },
                        })}
                    />
                }
            >
                <AttendanceTable
                    caption={t('dashboard.movements')}
                    rows={props.movements}
                    busy={busy}
                    empty={t('dashboard.movements_empty')}
                />
            </Section>

            <Section title={t('dashboard.trend')}>
                {props.daily.length === 0 ? (
                    <EmptyState title={t('dashboard.trend_empty')} hint="" />
                ) : (
                    <StatusChart
                        caption={t('dashboard.trend')}
                        firstColumn={t('common.date')}
                        rows={props.daily.map((row) => ({
                            ...row,
                            tick: formatDay(row.date),
                            label: formatDate(row.date),
                        }))}
                    />
                )}
            </Section>

            <div className="grid gap-8 lg:grid-cols-3 lg:gap-6">
                <FeedList title={t('dashboard.notices')} href={notices.index()}>
                    {props.notices.map((notice) => (
                        <li
                            key={notice.title}
                            className="flex items-start gap-2 p-4"
                        >
                            <div className="min-w-0 flex-1">
                                <p className="text-sm font-medium">
                                    {notice.title}
                                </p>
                                {notice.expires_at && (
                                    <p className="text-sm text-muted-foreground">
                                        {t('common.until', {
                                            date: formatDate(notice.expires_at),
                                        })}
                                    </p>
                                )}
                            </div>
                            {notice.priority === 'high' && (
                                <ToneBadge tone="danger">
                                    {t('info.important')}
                                </ToneBadge>
                            )}
                            {notice.is_pinned && (
                                <Pin
                                    className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                                    aria-label={t('info.pinned')}
                                />
                            )}
                        </li>
                    ))}
                </FeedList>
                <FeedList title={t('dashboard.events')} href={calendar.index()}>
                    {props.events.map((event) => (
                        <li key={`${event.title}${event.date}`} className="p-4">
                            <p className="text-sm font-medium">{event.title}</p>
                            <p className="text-sm text-muted-foreground">
                                {[
                                    formatDate(event.date),
                                    event.time,
                                    event.location,
                                ]
                                    .filter(Boolean)
                                    .join(', ')}
                            </p>
                        </li>
                    ))}
                </FeedList>
                <FeedList title={t('dashboard.documents')} href={info.index()}>
                    {props.documents.map((document) => (
                        <li
                            key={document.title}
                            className="flex items-start gap-3 p-4"
                        >
                            <FileText
                                className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <div className="min-w-0 flex-1 space-y-1">
                                <p className="text-sm font-medium">
                                    {document.title}
                                </p>
                                <VisibilityBadge
                                    visibility={document.visibility}
                                />
                            </div>
                            <span className="text-sm text-muted-foreground uppercase">
                                {document.extension}
                            </span>
                        </li>
                    ))}
                </FeedList>
            </div>
        </div>
    );
}

Dashboard.layout = { title: t('nav.dashboard') };
