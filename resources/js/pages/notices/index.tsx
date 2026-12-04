import { Head } from '@inertiajs/react';
import { Pin } from 'lucide-react';
import { ToneBadge, VisibilityBadge } from '@/components/badges';
import { EmptyState } from '@/components/empty-state';
import { FilterBar, SearchFilter, SelectFilter } from '@/components/filters';
import { Pagination } from '@/components/pagination';
import { useFilters } from '@/hooks/use-filters';
import { formatDate } from '@/lib/dates';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import noticeRoutes from '@/routes/notices';
import type { Paginated, Visibility } from '@/types';

type Notice = {
    title: string;
    description: string;
    category: string;
    priority: 'high' | 'normal' | 'low';
    is_pinned: boolean;
    publish_at: string | null;
    expires_at: string | null;
    author: string | null;
    visibility: Visibility;
};

type Props = {
    filters: { search: string | null; status: string };
    isManager: boolean;
    notices: Paginated<Notice>;
};

function NoticeCard({ notice }: { notice: Notice }) {
    const facts = [
        t(`notices.category.${notice.category}`),
        notice.publish_at && formatDate(notice.publish_at),
        notice.expires_at &&
            t('common.until', { date: formatDate(notice.expires_at) }),
        notice.author,
    ].filter(Boolean);

    return (
        <article className="space-y-2 rounded-lg border bg-card p-4 md:p-5">
            <div className="flex items-start gap-3">
                <h2 className="flex-1 font-semibold text-navy">
                    {notice.title}
                </h2>
                {notice.is_pinned && (
                    <Pin
                        className="mt-1 size-4 shrink-0 text-muted-foreground"
                        aria-label={t('info.pinned')}
                    />
                )}
            </div>
            <p className="max-w-prose text-sm leading-relaxed whitespace-pre-line">
                {notice.description}
            </p>
            <div className="flex flex-wrap items-center gap-x-4 gap-y-1.5 pt-1 text-sm text-muted-foreground">
                {notice.priority === 'high' && (
                    <ToneBadge tone="danger">{t('info.important')}</ToneBadge>
                )}
                <VisibilityBadge visibility={notice.visibility} />
                {facts.map((fact) => (
                    <span key={fact}>{fact}</span>
                ))}
            </div>
        </article>
    );
}

export default function NoticesIndex({ filters, isManager, notices }: Props) {
    const { apply, busy } = useFilters(noticeRoutes.index.url(), filters);

    return (
        <div className="space-y-5">
            <Head title={t('nav.notices')} />
            <FilterBar>
                <SearchFilter
                    label={t('notices.search')}
                    value={filters.search}
                    onChange={(search) => apply({ search }, 350)}
                />
                {isManager && (
                    <SelectFilter
                        label={t('common.status')}
                        value={filters.status}
                        allLabel={null}
                        options={['published', 'draft', 'archived'].map(
                            (status) => ({
                                value: status,
                                label: t(`notices.status.${status}`),
                            }),
                        )}
                        onChange={(status) => apply({ status })}
                    />
                )}
            </FilterBar>

            {notices.data.length === 0 ? (
                <EmptyState />
            ) : (
                <ul
                    aria-busy={busy}
                    className={cn(
                        'grid max-w-4xl gap-3 transition-opacity',
                        busy && 'opacity-60',
                    )}
                >
                    {notices.data.map((notice) => (
                        <li key={`${notice.title}${notice.publish_at}`}>
                            <NoticeCard notice={notice} />
                        </li>
                    ))}
                </ul>
            )}
            <Pagination page={notices} />
        </div>
    );
}

NoticesIndex.layout = { title: t('nav.notices') };
