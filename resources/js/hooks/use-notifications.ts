import { usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import { t } from '@/lib/i18n';
import { summary as summaryRoute } from '@/routes/notifications';
import type { NotificationSummary } from '@/types';

const EVERY = 60_000;
/** Asking keeps the user signed in, so it stops when nobody is at the screen. */
const IDLE = 10 * 60_000;

/** The notifications that came with the page, or newer ones that arrived since. */
export function useNotifications(): NotificationSummary {
    const { notifications } = usePage().props;
    const [newer, setNewer] = useState<{
        page: NotificationSummary;
        summary: NotificationSummary;
    } | null>(null);
    const current =
        newer?.page === notifications ? newer.summary : notifications;
    const latest = useRef(current);

    useEffect(() => {
        latest.current = current;
    }, [current]);

    useEffect(() => {
        let lastUsed = Date.now();
        let isGone = false;
        const used = () => {
            lastUsed = Date.now();
        };
        const ask = async () => {
            if (document.hidden || Date.now() - lastUsed > IDLE) {
                return;
            }

            try {
                const response = await fetch(summaryRoute.url(), {
                    headers: {
                        Accept: 'application/json',
                        // Otherwise the server goes 'back' to this address after a form.
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!response.ok || isGone) {
                    return;
                }

                const summary = (await response.json()) as NotificationSummary;
                const before = latest.current.latest[0]?.id ?? 0;
                const first = summary.latest[0];

                if (first && first.id > before && !first.is_read) {
                    toast.info(
                        `${t(`notifications.type.${first.type}`)}: ${first.title}`,
                    );
                }

                setNewer({ page: notifications, summary });
            } catch {
                // No connection. The next time may work.
            }
        };

        const timer = setInterval(() => void ask(), EVERY);
        window.addEventListener('pointerdown', used);
        window.addEventListener('keydown', used);

        return () => {
            isGone = true;
            clearInterval(timer);
            window.removeEventListener('pointerdown', used);
            window.removeEventListener('keydown', used);
        };
    }, [notifications]);

    return current;
}
