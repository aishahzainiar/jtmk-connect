import type { ReactNode } from 'react';
import { ToneBadge } from '@/components/badges';
import { formatMonth } from '@/lib/dates';
import { t } from '@/lib/i18n';

/**
 * The items of each month under their own heading, in the order they arrive.
 * They must arrive with the newest month first.
 */
export function MonthGroups<T>({
    items,
    dateOf,
    isFirstPage,
    children,
}: {
    items: T[];
    dateOf: (item: T) => string | null;
    /** Only the first page holds the newest month. */
    isFirstPage: boolean;
    children: (items: T[], title: string) => ReactNode;
}) {
    const months = new Map<string, T[]>();

    for (const item of items) {
        const month = dateOf(item)?.slice(0, 7) ?? '';
        months.set(month, [...(months.get(month) ?? []), item]);
    }

    return (
        <div className="space-y-10">
            {[...months].map(([month, group], index) => {
                const title = month ? formatMonth(month) : t('common.no_date');

                return (
                    <section key={month} className="min-w-0 space-y-4">
                        <div className="flex items-center gap-3">
                            <h2 className="text-xl font-bold text-navy">
                                {title}
                            </h2>
                            {index === 0 && isFirstPage && month && (
                                <ToneBadge tone="good">
                                    {t('common.newest')}
                                </ToneBadge>
                            )}
                            <span
                                className="h-px flex-1 bg-input"
                                aria-hidden="true"
                            />
                        </div>
                        {children(group, title)}
                    </section>
                );
            })}
        </div>
    );
}
