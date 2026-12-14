import {
    addMonths,
    eachDayOfInterval,
    format,
    formatDistanceToNow,
    parseISO,
} from 'date-fns';
import { enGB, ms } from 'date-fns/locale';
import { locale, t } from '@/lib/i18n';

const options = { locale: locale === 'ms' ? ms : enGB };

/** 04/12/2026 */
export function formatDate(date: string): string {
    return format(parseISO(date), 'dd/MM/yyyy');
}

/** Jumaat, 4 Disember 2026 */
export function formatLongDate(date: string): string {
    return format(parseISO(date), 'EEEE, d MMMM yyyy', options);
}

/** Disember 2026 */
export function formatMonth(month: string): string {
    return format(parseISO(`${month}-01`), 'MMMM yyyy', options);
}

/** Dis */
export function formatShortMonth(month: string): string {
    return format(parseISO(`${month}-01`), 'MMM', options);
}

export function formatDay(date: string): string {
    return format(parseISO(date), 'd');
}

export function formatRange(start: string, end: string): string {
    return start === end
        ? formatDate(start)
        : `${formatDate(start)} – ${formatDate(end)}`;
}

/** 04/12/2026, 09:30 for a full timestamp */
export function formatDateTime(value: string): string {
    return format(parseISO(value), 'dd/MM/yyyy, HH:mm');
}

/** 5 minit yang lalu */
export function formatAgo(value: string): string {
    return formatDistanceToNow(parseISO(value), {
        ...options,
        addSuffix: true,
    });
}

export function formatTimes(start: string | null, end: string | null): string {
    if (start === null) {
        return t('common.whole_day');
    }

    return end === null ? start : `${start} – ${end}`;
}

export function shiftMonth(month: string, amount: number): string {
    return format(addMonths(parseISO(`${month}-01`), amount), 'yyyy-MM');
}

export function daysBetween(from: string, to: string): string[] {
    return eachDayOfInterval({ start: parseISO(from), end: parseISO(to) }).map(
        (day) => format(day, 'yyyy-MM-dd'),
    );
}

/** Short weekday names for the first seven dates given. */
export function weekdayNames(days: string[]): string[] {
    return days.slice(0, 7).map((day) => format(parseISO(day), 'EEE', options));
}

/** Short weekday names, Monday first. 1 January 2024 was a Monday. */
export const weekdays = weekdayNames(daysBetween('2024-01-01', '2024-01-07'));
