import { Head } from '@inertiajs/react';
import { useState } from 'react';
import { ToneBadge, VisibilityBadge } from '@/components/badges';
import { EmptyState } from '@/components/empty-state';
import { FilterBar, SearchFilter, SelectFilter } from '@/components/filters';
import { MonthGroups } from '@/components/month-groups';
import {
    AddNoticeDialog,
    DeleteNoticeButton,
    EditNoticeDialog,
    PublishNoticeButton,
} from '@/components/notices/notice-actions';
import type {
    NoticeDetails,
    NoticeOptions,
} from '@/components/notices/notice-fields';
import { NoticeCover } from '@/components/notices/notice-cover';
import { Pagination } from '@/components/pagination';
import { Section } from '@/components/section';
import { Button } from '@/components/ui/button';
import { useFilters } from '@/hooks/use-filters';
import { formatDate } from '@/lib/dates';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import noticeRoutes from '@/routes/notices';
import type { Paginated } from '@/types';

type Notice = NoticeDetails & {
    publish_at: string | null;
    author: string | null;
    can: { update: boolean; delete: boolean };
};

type Props = {
    filters: { search: string | null; status: string };
    isManager: boolean;
    options: NoticeOptions;
    /** Not published yet. Staff receive only their own. */
    waiting: Notice[];
    notices: Paginated<Notice>;
};

const BOARD = 'grid gap-5 md:grid-cols-2 2xl:grid-cols-3';

/** A long notice starts short, so that the posters stay about the same size. */
function NoticeText({ text }: { text: string }) {
    const [isOpen, setIsOpen] = useState(false);
    const isLong = text.length > 240 || text.split('\n').length > 6;

    return (
        <div>
            <p
                className={cn(
                    'text-sm leading-relaxed break-words whitespace-pre-line',
                    isLong && !isOpen && 'line-clamp-5',
                )}
            >
                {text}
            </p>
            {isLong && (
                <Button
                    variant="link"
                    className="px-0"
                    aria-expanded={isOpen}
                    onClick={() => setIsOpen(!isOpen)}
                >
                    {t(isOpen ? 'notices.read_less' : 'notices.read_more')}
                </Button>
            )}
        </div>
    );
}

function NoticeCard({
    notice,
    options,
    isManager,
    isWaiting = false,
}: {
    notice: Notice;
    options: NoticeOptions;
    isManager: boolean;
    isWaiting?: boolean;
}) {
    const facts = [
        notice.publish_at && formatDate(notice.publish_at),
        notice.expires_at &&
            t('common.until', { date: formatDate(notice.expires_at) }),
        notice.author,
    ].filter(Boolean);

    return (
        <article className="flex h-full flex-col overflow-hidden rounded-lg border bg-card">
            <NoticeCover
                title={notice.title}
                category={notice.category}
                date={notice.publish_at}
                isPinned={notice.is_pinned}
            />
            <div className="flex flex-1 flex-col gap-3 p-4">
                <NoticeText text={notice.description} />
                <div className="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-sm text-muted-foreground">
                    {notice.priority === 'high' && (
                        <ToneBadge tone="danger">
                            {t('info.important')}
                        </ToneBadge>
                    )}
                    <VisibilityBadge visibility={notice.visibility} />
                    {facts.map((fact) => (
                        <span key={fact}>{fact}</span>
                    ))}
                </div>
                {(notice.can.update || notice.can.delete) && (
                    <div className="mt-auto flex flex-wrap gap-2 border-t pt-3">
                        {isWaiting && isManager && (
                            <PublishNoticeButton notice={notice} />
                        )}
                        {notice.can.update && (
                            <EditNoticeDialog
                                notice={notice}
                                options={options}
                                checkAgain={!isWaiting && !isManager}
                            />
                        )}
                        {notice.can.delete && (
                            <DeleteNoticeButton notice={notice} />
                        )}
                    </div>
                )}
            </div>
        </article>
    );
}

export default function NoticesIndex({
    filters,
    isManager,
    options,
    waiting,
    notices,
}: Props) {
    const { apply, busy } = useFilters(noticeRoutes.index.url(), filters);

    return (
        <div className="space-y-5">
            <Head title={t('nav.notices')} />
            <div className="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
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
                            options={['published', 'archived'].map(
                                (status) => ({
                                    value: status,
                                    label: t(`notices.status.${status}`),
                                }),
                            )}
                            onChange={(status) => apply({ status })}
                        />
                    )}
                </FilterBar>
                <AddNoticeDialog options={options} />
            </div>

            {waiting.length > 0 && (
                <Section
                    title={`${t('notices.waiting')} (${waiting.length})`}
                    className="rounded-lg border border-dashed p-4"
                >
                    <p className="text-sm text-muted-foreground">
                        {t('notices.waiting_hint')}
                    </p>
                    <ul className={BOARD}>
                        {waiting.map((notice) => (
                            <li key={notice.id}>
                                <NoticeCard
                                    notice={notice}
                                    options={options}
                                    isManager={isManager}
                                    isWaiting
                                />
                            </li>
                        ))}
                    </ul>
                </Section>
            )}

            {notices.data.length === 0 ? (
                <EmptyState />
            ) : (
                <div
                    aria-busy={busy}
                    className={cn('transition-opacity', busy && 'opacity-60')}
                >
                    <MonthGroups
                        items={notices.data}
                        dateOf={(notice) => notice.publish_at}
                        isFirstPage={notices.current_page === 1}
                    >
                        {(group) => (
                            <ul className={BOARD}>
                                {group.map((notice) => (
                                    <li key={notice.id}>
                                        <NoticeCard
                                            notice={notice}
                                            options={options}
                                            isManager={isManager}
                                        />
                                    </li>
                                ))}
                            </ul>
                        )}
                    </MonthGroups>
                </div>
            )}
            <Pagination page={notices} />
        </div>
    );
}

NoticesIndex.layout = { title: t('nav.notices') };
