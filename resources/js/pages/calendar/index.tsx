import { Head, Link } from '@inertiajs/react';
import { Cake, ChevronLeft, ChevronRight } from 'lucide-react';
import { useState } from 'react';
import { CategoryLabel } from '@/components/badges';
import { AddEventDialog } from '@/components/calendar/add-event-dialog';
import { DeleteEventButton } from '@/components/calendar/delete-event-button';
import { EditEventDialog } from '@/components/calendar/edit-event-dialog';
import type {
    EventDetails,
    EventOptions,
} from '@/components/calendar/event-fields';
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
import { neon } from '@/lib/colours';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import calendar from '@/routes/calendar';
import type { AttendanceRecord } from '@/types';

type CalendarEvent = EventDetails & { id: number };

type Props = {
    month: string;
    from: string;
    to: string;
    today: string;
    /** Null when the user may not add, change and delete events. */
    eventForm: EventOptions | null;
    events: CalendarEvent[];
    birthdays: { name: string; date: string }[];
    attendance: AttendanceRecord[];
};

type Entry = { text: string; colour: string };

/** How many entries fit in one day of the grid. */
const MAX_ENTRIES = 3;

const BIRTHDAY = '#FF4FD8';

const covers = (
    day: string,
    item: { start_date: string; end_date: string },
): boolean => item.start_date <= day && day <= item.end_date;

function Dot({ colour }: { colour: string }) {
    return (
        <span
            className="size-1.5 shrink-0 rounded-full"
            style={{ backgroundColor: neon(colour) }}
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
                isSelected && 'bg-accent',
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

function CalendarMonth({
    month,
    from,
    to,
    today,
    eventForm,
    events,
    birthdays,
    attendance,
    selected,
    onSelect,
}: Props & { selected: string; onSelect: (day: string) => void }) {
    const days = daysBetween(from, to);
    const dayEvents = events.filter((event) => covers(selected, event));
    const dayBirthdays = birthdays.filter(({ date }) => date === selected);
    const dayRecords = attendance.filter((record) => covers(selected, record));

    const entriesFor = (day: string): Entry[] => [
        ...events
            .filter((event) => covers(day, event))
            .map((event) => ({
                text: event.title,
                colour: event.type === 'public_holiday' ? '#FF5C7A' : '#C084FC',
            })),
        ...birthdays
            .filter(({ date }) => date === day)
            .map(({ name }) => ({
                text: t('calendar.birthday_of', { name }),
                colour: BIRTHDAY,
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
                            onSelect={() => onSelect(day)}
                        />
                    ))}
                </div>
            </div>

            <div aria-live="polite">
                <Section title={formatLongDate(selected)}>
                    {dayEvents.length +
                        dayBirthdays.length +
                        dayRecords.length ===
                    0 ? (
                        <p className="text-sm text-muted-foreground">
                            {t('calendar.nothing')}
                        </p>
                    ) : (
                        <ul className="divide-y rounded-lg border bg-card text-sm">
                            {dayEvents.map((event) => (
                                <li key={`event-${event.id}`} className="p-3">
                                    <p className="font-medium">{event.title}</p>
                                    <p className="text-muted-foreground">
                                        {[
                                            t(`calendar.type.${event.type}`),
                                            event.time && event.end_time
                                                ? `${event.time} - ${event.end_time}`
                                                : event.time,
                                            event.location,
                                        ]
                                            .filter(Boolean)
                                            .join(', ')}
                                    </p>
                                    {event.description && (
                                        <p className="mt-1 break-words whitespace-pre-line">
                                            {event.description}
                                        </p>
                                    )}
                                    {eventForm && (
                                        <div className="mt-3 flex flex-wrap gap-2">
                                            <EditEventDialog
                                                options={eventForm}
                                                event={event}
                                            />
                                            <DeleteEventButton event={event} />
                                        </div>
                                    )}
                                </li>
                            ))}
                            {dayBirthdays.map(({ name }) => (
                                <li
                                    key={`birthday-${name}`}
                                    className="flex items-start gap-3 p-3"
                                >
                                    <Cake
                                        className="mt-0.5 size-4 shrink-0 text-magenta"
                                        aria-hidden="true"
                                    />
                                    <div>
                                        <p className="font-medium">{name}</p>
                                        <p className="text-muted-foreground">
                                            {t('calendar.birthday')}
                                        </p>
                                    </div>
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
    const { month, today, eventForm } = props;
    const [picked, setPicked] = useState<{ month: string; day: string } | null>(
        null,
    );
    // Another month starts again at today, or at its first day.
    const firstDay = today.startsWith(month) ? today : `${month}-01`;
    const selected = picked?.month === month ? picked.day : firstDay;
    const monthLink = (amount: number) =>
        calendar.index({ query: { month: shiftMonth(month, amount) } });

    return (
        <div className="space-y-5">
            <Head title={t('nav.calendar')} />
            <div className="flex flex-wrap items-center gap-2">
                <h2 className="min-w-fit flex-1 text-xl font-semibold tracking-tight text-navy">
                    {formatMonth(month)}
                </h2>
                {eventForm && (
                    <AddEventDialog options={eventForm} day={selected} />
                )}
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
            <CalendarMonth
                key={month}
                {...props}
                selected={selected}
                onSelect={(day) => setPicked({ month, day })}
            />
        </div>
    );
}

CalendarIndex.layout = { title: t('nav.calendar') };
