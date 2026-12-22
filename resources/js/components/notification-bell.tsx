import { Link } from '@inertiajs/react';
import { Bell, Hourglass } from 'lucide-react';
import { NotificationText } from '@/components/notification-text';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useNotifications } from '@/hooks/use-notifications';
import { t } from '@/lib/i18n';
import actionPlans from '@/routes/action-plans';
import attendance from '@/routes/attendance';
import attendanceReports from '@/routes/attendance-reports';
import bookings from '@/routes/bookings';
import notices from '@/routes/notices';
import { index, open, read } from '@/routes/notifications';

export function NotificationBell() {
    const {
        unread,
        waiting,
        waiting_attendance,
        waiting_reports,
        waiting_plans,
        waiting_bookings,
        plan_tasks,
        latest,
    } = useNotifications();
    const tasks = [
        {
            text: 'notifications.waiting',
            count: waiting,
            href: notices.index(),
        },
        {
            text: 'notifications.waiting_attendance',
            count: waiting_attendance,
            href: attendance.index(),
        },
        {
            text: 'notifications.waiting_reports',
            count: waiting_reports,
            href: attendanceReports.index(),
        },
        {
            text: 'notifications.waiting_plans',
            count: waiting_plans,
            href: actionPlans.index({ query: { show: 'waiting' } }),
        },
        {
            text: 'notifications.waiting_bookings',
            count: waiting_bookings,
            href: bookings.index(),
        },
        {
            text: 'notifications.plan_tasks',
            count: plan_tasks,
            href: actionPlans.index({ query: { show: 'tasks' } }),
        },
    ].filter(({ count }) => count > 0);

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                aria-label={t('notifications.bell', { count: unread })}
                className="relative flex size-11 items-center justify-center rounded-full outline-none hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring md:size-9"
            >
                <Bell className="size-5" aria-hidden="true" />
                {unread > 0 && (
                    <span
                        className="absolute top-0 right-0 flex h-5 min-w-5 items-center justify-center rounded-full bg-destructive px-1 text-xs font-bold text-destructive-foreground tabular-nums md:-top-1 md:-right-1"
                        aria-hidden="true"
                    >
                        {unread > 99 ? '99+' : unread}
                    </span>
                )}
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="end"
                className="max-h-[min(36rem,80dvh)] w-[min(24rem,calc(100vw-2rem))] overflow-y-auto"
            >
                <DropdownMenuLabel>{t('nav.notifications')}</DropdownMenuLabel>
                {tasks.map(({ text, count, href }) => (
                    <DropdownMenuItem key={text} asChild>
                        <Link
                            href={href}
                            className="cursor-pointer items-center gap-3 border border-amber-400 bg-amber-50 p-3 font-semibold text-amber-900"
                        >
                            <Hourglass className="size-5 text-amber-900" />
                            {t(text, { count })}
                        </Link>
                    </DropdownMenuItem>
                ))}
                {latest.length === 0 && (
                    <p className="px-2 py-4 text-sm text-muted-foreground">
                        {t('notifications.none')}
                    </p>
                )}
                {latest.map((item) => (
                    <DropdownMenuItem key={item.id} asChild>
                        <Link
                            href={open(item.id)}
                            as="button"
                            className="w-full cursor-pointer py-2.5"
                        >
                            <NotificationText item={item} />
                        </Link>
                    </DropdownMenuItem>
                ))}
                <DropdownMenuSeparator />
                {unread > 0 && (
                    <DropdownMenuItem asChild className="min-h-11 md:min-h-9">
                        <Link
                            href={read()}
                            as="button"
                            preserveScroll
                            className="w-full cursor-pointer"
                        >
                            {t('notifications.read_all')}
                        </Link>
                    </DropdownMenuItem>
                )}
                <DropdownMenuItem asChild className="min-h-11 md:min-h-9">
                    <Link
                        href={index()}
                        className="w-full cursor-pointer font-medium text-primary"
                    >
                        {t('common.view_all')}
                    </Link>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
