import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

export type Filters = Record<string, string | null | undefined>;

/**
 * Keeps filters in the address bar, so a filtered page can be refreshed or bookmarked.
 * Changing any filter returns to the first page of results.
 */
export function useFilters(url: string, filters: Filters) {
    const [busy, setBusy] = useState(false);
    const timer = useRef<ReturnType<typeof setTimeout>>(undefined);
    const latest = useRef(filters);

    useEffect(() => {
        latest.current = filters;
    }, [filters]);

    useEffect(() => () => clearTimeout(timer.current), []);

    function apply(changes: Filters, delay = 0) {
        // Keep changes that are still waiting, so typing then picking a date uses both.
        latest.current = { ...latest.current, ...changes };
        clearTimeout(timer.current);
        timer.current = setTimeout(() => {
            const query = Object.fromEntries(
                Object.entries(latest.current).filter(([, value]) => value),
            ) as Record<string, string>;

            router.get(url, query, {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onStart: () => setBusy(true),
                onFinish: () => setBusy(false),
            });
        }, delay);
    }

    return { apply, busy };
}
