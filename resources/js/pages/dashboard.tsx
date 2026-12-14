import { Head, Link } from '@inertiajs/react';
import { Cake, CalendarOff, CircleAlert, FileText, Pin } from 'lucide-react';
import { useState, type ReactNode } from 'react';
import { ToneBadge, VisibilityBadge } from '@/components/badges';
import { DateFilter, FilterBar } from '@/components/filters';
import { ImageSlider } from '@/components/image-slider';
import { Section } from '@/components/section';
import { useFilters } from '@/hooks/use-filters';
import { formatDate, formatLongDate } from '@/lib/dates';
import { neon } from '@/lib/colours';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import calendar from '@/routes/calendar';
import info from '@/routes/info';
import notices from '@/routes/notices';
import type { Visibility } from '@/types';

type Props = {
    filters: { date: string };
    isWorkingDay: boolean;
    isFuture: boolean;
    cards: { key: string; label: string; count: number; colour: string }[];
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
        is_birthday: boolean;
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

/** Placeholders. Put the real pictures in public/images/slides and describe each one in alt. */
const slides = [1, 2, 3, 4, 5, 6].map((number) => ({
    src: `/images/slides/slide-${number}.svg`,
    alt: t('slider.placeholder', { number }),
}));

/** What the system is for. */
function Introduction() {
    return (
        <section className="rounded-lg border bg-card p-4 md:p-6">
            <h2 className="neon-split text-2xl font-bold text-navy md:text-3xl">
                {t('dashboard.welcome')}
            </h2>
            <p className="mt-2 max-w-3xl text-muted-foreground">
                {t('dashboard.introduction')}
            </p>
        </section>
    );
}

/**
 * The buttons for administrators, in this order. A button can count several categories.
 * Emergency leave (CK), other (LL) and unverified records have no button.
 */
const cardGroups: { key: string; codes: string[] }[] = [
    { key: 'total', codes: ['total'] },
    { key: 'present', codes: ['present'] },
    { key: 'CR', codes: ['CR'] },
    { key: 'CS', codes: ['CS'] },
    { key: 'unrecorded', codes: ['CTR', 'CG'] },
    { key: 'away', codes: ['BL', 'KL'] },
    { key: 'official', codes: ['MS', 'UR'] },
    // Normal staff receive these two instead of the categories.
    { key: 'leave', codes: ['leave'] },
    { key: 'movement', codes: ['movement'] },
];

function groupCards(cards: Props['cards']): Props['cards'] {
    return cardGroups.flatMap(({ key, codes }) => {
        const members = cards.filter((card) => codes.includes(card.key));

        return members.length === 0
            ? []
            : [
                  {
                      key,
                      label:
                          codes.length === 1
                              ? members[0].label
                              : t(`dashboard.cards.${key}`),
                      count: members.reduce((sum, card) => sum + card.count, 0),
                      colour: members[0].colour,
                  },
              ];
    });
}

/** One number at a time. The buttons choose which one. */
function StatusCards({
    cards,
    isFuture,
    busy,
}: Pick<Props, 'cards' | 'isFuture'> & { busy: boolean }) {
    const [selected, setSelected] = useState('present');
    const pending = cards.find((card) => card.key === 'pending')?.count ?? 0;
    const choices = groupCards(cards);
    const shown = choices.find((card) => card.key === selected);
    const labelOf = (card: Props['cards'][number]) =>
        card.key === 'present' && isFuture
            ? t('dashboard.expected')
            : card.label;

    return (
        <div className="flex flex-1 flex-col gap-3">
            <div
                aria-busy={busy}
                className="flex flex-1 flex-col justify-center gap-5 rounded-lg border bg-card p-4 md:p-6"
            >
                {shown && (
                    <div aria-live="polite" className="shrink-0">
                        <p className="neon-number text-6xl font-bold tabular-nums">
                            {shown.count}
                        </p>
                        <p className="mt-1 text-muted-foreground">
                            {labelOf(shown)}
                        </p>
                    </div>
                )}
                <div className="flex flex-wrap gap-2">
                    {choices.map((card) => (
                        <button
                            key={card.key}
                            type="button"
                            aria-pressed={card.key === shown?.key}
                            onClick={() => setSelected(card.key)}
                            className={cn(
                                'flex min-h-11 items-center gap-2 rounded-full border px-3 text-sm outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 md:min-h-8',
                                card.key === shown?.key
                                    ? 'border-primary bg-primary text-primary-foreground'
                                    : 'hover:bg-accent',
                            )}
                        >
                            <span
                                className={cn(
                                    'size-2 shrink-0 rounded-full',
                                    card.key === shown?.key &&
                                        'ring-2 ring-primary-foreground',
                                )}
                                style={{ backgroundColor: neon(card.colour) }}
                                aria-hidden="true"
                            />
                            {labelOf(card)}
                        </button>
                    ))}
                </div>
            </div>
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

            <Introduction />
            {/* Side by side on wide screens, and below each other on phones. */}
            <div className="grid gap-6 lg:grid-cols-2">
                <ImageSlider slides={slides} />
                <div className="flex min-w-0 flex-col gap-5">
                    <div className="flex flex-wrap items-end justify-between gap-4">
                        <h2 className="text-xl font-semibold tracking-tight text-navy">
                            {formatLongDate(filters.date)}
                        </h2>
                        <FilterBar>
                            <DateFilter
                                value={filters.date}
                                onChange={(date) => apply({ date })}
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
                </div>
            </div>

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
                            <p className="flex items-start gap-2 text-sm font-medium">
                                {event.is_birthday && (
                                    <Cake
                                        className="mt-0.5 size-4 shrink-0 text-magenta"
                                        aria-hidden="true"
                                    />
                                )}
                                {event.title}
                            </p>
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
