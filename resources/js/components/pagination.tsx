import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import type { Paginated } from '@/types';

function PageLink({ href, label }: { href: string | null; label: string }) {
    return href === null ? (
        <Button variant="outline" disabled>
            {label}
        </Button>
    ) : (
        <Button variant="outline" asChild>
            <Link href={href}>{label}</Link>
        </Button>
    );
}

export function Pagination({ page }: { page: Paginated<unknown> }) {
    if (page.total === 0) {
        return null;
    }

    return (
        <nav className="flex flex-wrap items-center justify-between gap-3">
            <p className="text-sm text-muted-foreground tabular-nums">
                {t('common.range', {
                    from: page.from ?? 0,
                    total: page.total,
                    to: page.to ?? 0,
                })}
            </p>
            {page.last_page > 1 && (
                <div className="flex gap-2">
                    <PageLink
                        href={page.prev_page_url}
                        label={t('common.previous')}
                    />
                    <PageLink
                        href={page.next_page_url}
                        label={t('common.next')}
                    />
                </div>
            )}
        </nav>
    );
}
