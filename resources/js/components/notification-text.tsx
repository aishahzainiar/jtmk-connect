import {
    BadgeCheck,
    CircleX,
    ClipboardList,
    Hourglass,
    ListChecks,
    Pin,
    Undo2,
    type LucideIcon,
} from 'lucide-react';
import { formatAgo } from '@/lib/dates';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { NotificationItem } from '@/types';

const looks: Record<NotificationItem['type'], [LucideIcon, string]> = {
    notice_waiting: [Hourglass, 'bg-amber-100 text-amber-900'],
    notice_published: [BadgeCheck, 'bg-emerald-100 text-emerald-800'],
    notice_refused: [CircleX, 'bg-rose-100 text-rose-800'],
    notice_new: [Pin, 'bg-accent text-accent-foreground'],
    action_required: [ClipboardList, 'bg-fuchsia-100 text-fuchsia-900'],
    attendance_waiting: [Hourglass, 'bg-amber-100 text-amber-900'],
    attendance_verified: [BadgeCheck, 'bg-emerald-100 text-emerald-800'],
    attendance_refused: [CircleX, 'bg-rose-100 text-rose-800'],
    report_waiting: [Hourglass, 'bg-amber-100 text-amber-900'],
    report_signed: [BadgeCheck, 'bg-emerald-100 text-emerald-800'],
    plan_assigned: [ClipboardList, 'bg-fuchsia-100 text-fuchsia-900'],
    plan_submitted: [Hourglass, 'bg-amber-100 text-amber-900'],
    plan_verified: [BadgeCheck, 'bg-emerald-100 text-emerald-800'],
    plan_returned: [Undo2, 'bg-rose-100 text-rose-800'],
    plan_progress: [ListChecks, 'bg-accent text-accent-foreground'],
    booking_waiting: [Hourglass, 'bg-amber-100 text-amber-900'],
    booking_approved: [BadgeCheck, 'bg-emerald-100 text-emerald-800'],
    booking_refused: [CircleX, 'bg-rose-100 text-rose-800'],
};

/** What happened, to what, by whom and when. Unread ones are bold and have a dot. */
export function NotificationText({ item }: { item: NotificationItem }) {
    const [Icon, colours] = looks[item.type];

    return (
        <span className="flex w-full min-w-0 items-start gap-3 text-left">
            <span
                className={cn(
                    'flex size-9 shrink-0 items-center justify-center rounded-full',
                    colours,
                )}
            >
                <Icon className="size-5 text-current" aria-hidden="true" />
            </span>
            <span className="min-w-0 flex-1">
                <span className="block text-sm text-muted-foreground">
                    {t(`notifications.type.${item.type}`)}
                </span>
                <span
                    className={cn(
                        'block text-sm break-words',
                        item.is_read ? 'font-medium' : 'font-bold',
                    )}
                >
                    {item.title}
                </span>
                <span className="block text-sm text-muted-foreground">
                    {[item.actor, formatAgo(item.created_at)]
                        .filter(Boolean)
                        .join(', ')}
                </span>
            </span>
            {!item.is_read && (
                <span className="mt-2 size-2.5 shrink-0 rounded-full bg-magenta">
                    <span className="sr-only">{t('notifications.unread')}</span>
                </span>
            )}
        </span>
    );
}
