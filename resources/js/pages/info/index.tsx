import { Head } from '@inertiajs/react';
import { Pin } from 'lucide-react';
import { ToneBadge, VisibilityBadge } from '@/components/badges';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { FilterBar, SearchFilter, SelectFilter } from '@/components/filters';
import { EmailLink, PersonCell, PhoneLink } from '@/components/person-cell';
import { Section } from '@/components/section';
import { useFilters } from '@/hooks/use-filters';
import { formatDate } from '@/lib/dates';
import { t } from '@/lib/i18n';
import info from '@/routes/info';
import type { Visibility } from '@/types';

type Props = {
    filters: { search: string | null; category: string | null };
    categories: { name: string; slug: string }[];
    articles: {
        title: string;
        body: string;
        category: string;
        is_pinned: boolean;
    }[];
    documents: {
        title: string;
        description: string | null;
        category: string | null;
        extension: string;
        is_important: boolean;
        updated_at: string;
        visibility: Visibility;
    }[];
    contacts: {
        name: string;
        phone: string | null;
        extension: string | null;
        email: string | null;
    }[];
};

export default function InfoIndex({
    filters,
    categories,
    articles,
    documents,
    contacts,
}: Props) {
    const { apply, busy } = useFilters(info.index.url(), filters);

    return (
        <div className="space-y-8">
            <Head title={t('nav.information')} />
            <FilterBar>
                <SearchFilter
                    label={t('info.search')}
                    value={filters.search}
                    onChange={(search) => apply({ search }, 350)}
                />
                <SelectFilter
                    label={t('common.category')}
                    value={filters.category}
                    options={categories.map((category) => ({
                        value: category.slug,
                        label: category.name,
                    }))}
                    onChange={(category) => apply({ category })}
                />
            </FilterBar>

            {articles.length + documents.length + contacts.length === 0 && (
                <EmptyState />
            )}

            {articles.length > 0 && (
                <Section title={t('info.articles')}>
                    <div className="divide-y rounded-lg border bg-card">
                        {articles.map((article) => (
                            <details key={article.title}>
                                <summary className="flex min-h-14 cursor-pointer items-center gap-3 px-4 py-3">
                                    <span className="min-w-0 flex-1">
                                        <PersonCell
                                            name={article.title}
                                            note={article.category}
                                        />
                                    </span>
                                    {article.is_pinned && (
                                        <Pin
                                            className="size-4 shrink-0 text-muted-foreground"
                                            aria-label={t('info.pinned')}
                                        />
                                    )}
                                </summary>
                                <p className="max-w-prose px-4 pb-4 text-sm leading-relaxed whitespace-pre-line">
                                    {article.body}
                                </p>
                            </details>
                        ))}
                    </div>
                </Section>
            )}

            {documents.length > 0 && (
                <Section title={t('info.documents')}>
                    <DataTable
                        caption={t('info.documents')}
                        rows={documents}
                        busy={busy}
                        columns={[
                            {
                                header: t('info.title'),
                                primary: true,
                                cell: (row) => (
                                    <div className="space-y-1">
                                        <PersonCell
                                            name={row.title}
                                            note={row.description}
                                        />
                                        <div className="flex flex-wrap gap-1.5">
                                            {row.is_important && (
                                                <ToneBadge tone="warning">
                                                    {t('info.important')}
                                                </ToneBadge>
                                            )}
                                            <VisibilityBadge
                                                visibility={row.visibility}
                                            />
                                        </div>
                                    </div>
                                ),
                            },
                            {
                                header: t('common.category'),
                                cell: (row) => row.category ?? '–',
                            },
                            {
                                header: t('info.type'),
                                cell: (row) => row.extension.toUpperCase(),
                            },
                            {
                                header: t('info.updated'),
                                className: 'tabular-nums',
                                cell: (row) => formatDate(row.updated_at),
                            },
                        ]}
                    />
                </Section>
            )}

            {contacts.length > 0 && (
                <Section title={t('info.contacts')}>
                    <DataTable
                        caption={t('info.contacts')}
                        rows={contacts}
                        busy={busy}
                        columns={[
                            {
                                header: t('common.name'),
                                primary: true,
                                cell: (row) => <PersonCell name={row.name} />,
                            },
                            {
                                header: t('staff.phone'),
                                cell: (row) => <PhoneLink phone={row.phone} />,
                            },
                            {
                                header: t('info.extension'),
                                cell: (row) => row.extension ?? '–',
                            },
                            {
                                header: t('account.email_short'),
                                cell: (row) => <EmailLink email={row.email} />,
                            },
                        ]}
                    />
                </Section>
            )}
        </div>
    );
}

InfoIndex.layout = { title: t('nav.information') };
