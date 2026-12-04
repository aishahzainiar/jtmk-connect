import { Head, Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useState } from 'react';
import { CategoryLabel } from '@/components/badges';
import { Section } from '@/components/section';
import { Button } from '@/components/ui/button';
import {
    daysBetween,
    formatDay,
    formatLongDate,
    formatMonth,
    formatTimes,
    shiftMonth,
    weekdayNames,
} from '@/lib/dates';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import calendar from '@/routes/calendar';
import type { AttendanceRecord } from '@/types';

type CalendarEvent = {
    title: string;
    type: string;
    start_date: string;
    end_date: string;
    time: string | null;
    location: string | null;
};

type Props = {
    month: string;
    from: string;
    to: string;
    today: string;
    events: CalendarEvent[];
    attendance: AttendanceRecord[];
};

type Entry = { text: string; colour: string };

/** How many entries fit in one day of the grid. */
const MAX_ENTRIES = 3;

const covers = (
    day: string,
    item: { start_date: string; end_date: string },
): boolean => item.start_date <= day && day <= item.end_date;

function Dot({ colour }: { colour: string }) {
    return (
        <span
            className="size-1.5 shrink-0 rounded-full"
            style={{ backgroundColor: colour }}
        />
    );
}

function DayButton({
    day,
    entries,
    isSelected,
    isToday,
    isOutside,
    onSelect,
}: {
    day: string;
    entries: Entry[];
    isSelected: boolean;
    isToday: boolean;
    isOutside: boolean;
    onSelect: () => void;
}) {
    const shown = entries.slice(0, MAX_ENTRIES);

    return (
        <button
            type="button"
            aria-pressed={isSelected}
            aria-current={isToday ? 'date' : undefined}
            aria-label={`${formatLongDate(day)}, ${t('calendar.count', { count: entries.length })}`}
            onClick={onSelect}
            className={cn(
                'flex min-h-14 min-w-0 flex-col items-center gap-1 bg-card p-1 outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset md:min-h-28 md:items-stretch md:p-1.5',
                isOutside && 'bg-background text-muted-foreground',
                isSelected && 'bg-teal-50',
            )}
        >
            <span
                className={cn(
                    'flex size-7 items-center justify-center rounded-full text-sm tabular-nums',
                    isToday &&
                        'bg-primary font-semibold text-primary-foreground',
                )}
            >
                {formatDay(day)}
            </span>
            <span className="flex gap-0.5 md:hidden">
                {shown.map((entry, index) => (
                    <Dot key={index} colour={entry.colour} />
                ))}
            </span>
            <span className="hidden min-w-0 space-y-0.5 text-left text-xs md:block">
                {shown.map((entry, index) => (
                    <span key={index} className="flex items-center gap-1.5">
                        <Dot colour={entry.colour} />
                        <span className="truncate">{entry.text}</span>
                    </span>
                ))}
                {entries.length > MAX_ENTRIES && (
                    <span className="block text-muted-foreground">
                        {t('calendar.more', {
                            count: entries.length - MAX_ENTRIES,
                        })}
                    </span>
                )}
            </span>
        </button>
    );
}

function CalendarMonth({ month, from, to, today, events, attendance }: Props) {
    const days = daysBetween(from, to);
    const [selected, setSelected] = useState(
        today.startsWith(month) ? today : `${month}-01`,
    );
    const dayEvents = events.filter((event) => covers(selected, event));
    const dayRecords = attendance.filter((record) => covers(selected, record));

    const entriesFor = (day: string): Entry[] => [
        ...events
            .filter((event) => covers(day, event))
            .map((event) => ({
                text: event.title,
                colour: event.type === 'public_holiday' ? '#B91C1C' : '#102A43',
            })),
        ...attendance
            .filter((record) => covers(day, record))
            .map((record) => ({
                text: record.staff_name,
                colour: record.category.colour,
            })),
    ];

    return (
        <div className="grid gap-6 xl:grid-cols-[1fr_20rem]">
            <div className="min-w-0 self-start overflow-hidden rounded-lg border bg-border">
                <div
                    className="grid grid-cols-7 bg-card text-center text-sm text-muted-foreground"
                    aria-hidden="true"
                >
                    {weekdayNames(days).map((name) => (
                        <div key={name} className="py-2">
                            {name}
                        </div>
                    ))}
                </div>
                <div className="mt-px grid grid-cols-7 gap-px">
                    {days.map((day) => (
                        <DayButton
                            key={day}
                            day={day}
                            entries={entriesFor(day)}
                            isSelected={day === selected}
                            isToday={day === today}
                            isOutside={!day.startsWith(month)}
                            onSelect={() => setSelected(day)}
                        />
                    ))}
                </div>
            </div>

            <div aria-live="polite">
                <Section title={formatLongDate(selected)}>
                    {dayEvents.length + dayRecords.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            {t('calendar.nothing')}
                        </p>
                    ) : (
                        <ul className="divide-y rounded-lg border bg-card text-sm">
                            {dayEvents.map((event, index) => (
                                <li key={`event-${index}`} className="p-3">
                                    <p className="font-medium">{event.title}</p>
                                    <p className="text-muted-foreground">
                                        {[
                                            t(`calendar.type.${event.type}`),
                                            event.time,
                                            event.location,
                                        ]
                                            .filter(Boolean)
                                            .join(', ')}
                                    </p>
                                </li>
                            ))}
                            {dayRecords.map((record, index) => (
                                <li key={`record-${index}`} className="p-3">
                                    <p className="font-medium">
                                        {record.staff_name}
                                    </p>
                                    <p className="flex flex-wrap gap-x-3 text-muted-foreground">
                                        <CategoryLabel
                                            category={record.category}
                                        />
                                        <span className="tabular-nums">
                                            {formatTimes(
                                                record.start_time,
                                                record.end_time,
                                            )}
                                        </span>
                                    </p>
                                </li>
                            ))}
                        </ul>
                    )}
                </Section>
            </div>
        </div>
    );
}

export default function CalendarIndex(props: Props) {
    const { month } = props;
    const monthLink = (amount: number) =>
        calendar.index({ query: { month: shiftMonth(month, amount) } });

    return (
        <div className="space-y-5">
            <Head title={t('nav.calendar')} />
            <div className="flex items-center gap-2">
                <h2 className="flex-1 text-xl font-semibold tracking-tight text-navy">
                    {formatMonth(month)}
                </h2>
                <Button variant="outline" asChild>
                    <Link href={calendar.index()}>{t('calendar.today')}</Link>
                </Button>
                <Button variant="outline" size="icon" asChild>
                    <Link
                        href={monthLink(-1)}
                        aria-label={t('calendar.previous')}
                        preserveScroll
                    >
                        <ChevronLeft />
                    </Link>
                </Button>
                <Button variant="outline" size="icon" asChild>
                    <Link
                        href={monthLink(1)}
                        aria-label={t('calendar.next')}
                        preserveScroll
                    >
                        <ChevronRight />
                    </Link>
                </Button>
            </div>
            <CalendarMonth key={month} {...props} />
        </div>
    );
}

CalendarIndex.layout = { title: t('nav.calendar') };
