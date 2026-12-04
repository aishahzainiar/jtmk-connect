import { router } from '@inertiajs/react';
import { useEffect, useSyncExternalStore } from 'react';
import { toast } from 'sonner';
import { t } from '@/lib/i18n';

function subscribe(callback: () => void) {
    window.addEventListener('online', callback);
    window.addEventListener('offline', callback);

    return () => {
        window.removeEventListener('online', callback);
        window.removeEventListener('offline', callback);
    };
}

export function useOnline(): boolean {
    return useSyncExternalStore(subscribe, () => navigator.onLine);
}

/** Stops page visits and form submissions while offline, so nothing looks saved when it was not. */
export function useOfflineGuard(): void {
    useEffect(
        () =>
            router.on('before', () => {
                if (navigator.onLine) {
                    return;
                }

                toast.error(t('connection.blocked'), { id: 'offline' });

                return false;
            }),
        [],
    );
}
