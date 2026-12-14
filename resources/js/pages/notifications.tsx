import { Head, Link, usePage } from '@inertiajs/react';
import type { AnnouncementFile } from '@/components/announcements/announcement-fields';
import { FileLinks } from '@/components/announcements/file-links';
import { EmptyState } from '@/components/empty-state';
import { NotificationText } from '@/components/notification-text';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/dates';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { open, read } from '@/routes/notifications';
import type { NotificationItem, Paginated } from '@/types';

type Item = NotificationItem & {
    /** For "action_required", unless it was deleted. */
    announcement: {
        date: string;
        body: string;
        files: AnnouncementFile[];
    } | null;
};

export default function Notifications({ items }: { items: Paginated<Item> }) {
    const { unread } = usePage().props.notifications;

    return (
        <div className="max-w-4xl space-y-5">
            <Head title={t('nav.notifications')} />
            {unread > 0 && (
                <Button variant="outline" asChild>
                    <Link href={read()} as="button" preserveScroll>
                        {t('notifications.read_all')}
                    </Link>
                </Button>
            )}
            {items.data.length === 0 ? (
                <EmptyState />
            ) : (
                <ul className="divide-y rounded-lg border bg-card">
                    {items.data.map((item) => (
                        <li
                            key={item.id}
                            className={cn(!item.is_read && 'bg-accent/50')}
                        >
                            <Link
                                href={open(item.id)}
                                as="button"
                                preserveScroll
                                className="w-full cursor-pointer p-4 outline-none hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring focus-visible:ring-inset"
                            >
                                <NotificationText item={item} />
                            </Link>
                            {item.announcement && (
                                <div className="space-y-2 pr-4 pb-4 pl-16 text-sm">
                                    <p className="text-muted-foreground">
                                        {t('common.date')}:{' '}
                                        {formatDate(item.announcement.date)}
                                    </p>
                                    <p className="max-w-prose leading-relaxed break-words whitespace-pre-line">
                                        {item.announcement.body}
                                    </p>
                                    <FileLinks
                                        files={item.announcement.files}
                                    />
                                </div>
                            )}
                        </li>
                    ))}
                </ul>
            )}
            <Pagination page={items} />
        </div>
    );
}

Notifications.layout = { title: t('nav.notifications') };
