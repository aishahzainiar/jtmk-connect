import { Head } from '@inertiajs/react';
import { Download, Eye, Pin } from 'lucide-react';
import { ToneBadge, VisibilityBadge } from '@/components/badges';
import { DataTable, type Column } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { FilterBar, SearchFilter, SelectFilter } from '@/components/filters';
import {
    AddArticleDialog,
    AddContactDialog,
    AddDocumentDialog,
    ArticleActions,
    ContactActions,
    DocumentActions,
} from '@/components/info/info-actions';
import type {
    Article,
    ContactItem,
    DocumentItem,
    InfoOptions,
} from '@/components/info/info-fields';
import { EmailLink, PersonCell, PhoneLink } from '@/components/person-cell';
import { Section } from '@/components/section';
import { Button } from '@/components/ui/button';
import { useFilters } from '@/hooks/use-filters';
import { formatDate } from '@/lib/dates';
import { t } from '@/lib/i18n';
import info from '@/routes/info';
import documentRoutes from '@/routes/info/documents';

type DocumentRow = DocumentItem & {
    category: string | null;
    extension: string;
    size: string;
    updated_at: string;
    has_file: boolean;
    /** The browser can show it. Word and Excel files can only be downloaded. */
    is_viewable: boolean;
};

type Props = {
    filters: { search: string | null; category: string | null };
    categories: { name: string; slug: string }[];
    /** Null for staff, who read and download only. */
    options: InfoOptions | null;
    articles: (Article & { category: string })[];
    documents: DocumentRow[];
    contacts: ContactItem[];
};

function FileButtons({ file }: { file: DocumentRow }) {
    if (!file.has_file) {
        return (
            <span className="text-muted-foreground">{t('info.no_file')}</span>
        );
    }

    return (
        <>
            {file.is_viewable && (
                <Button variant="outline" asChild>
                    <a
                        href={documentRoutes.view.url(file.id)}
                        target="_blank"
                        rel="noreferrer"
                        aria-label={`${t('info.view')}: ${file.title}`}
                    >
                        <Eye aria-hidden="true" />
                        {t('info.view')}
                    </a>
                </Button>
            )}
            <Button variant="outline" asChild>
                <a
                    href={documentRoutes.download.url(file.id)}
                    download
                    aria-label={`${t('info.download')}: ${file.title}`}
                >
                    <Download aria-hidden="true" />
                    {t('info.download')}
                </a>
            </Button>
        </>
    );
}

function ArticleList({
    articles,
    options,
}: {
    articles: Props['articles'];
    options: InfoOptions | null;
}) {
    return (
        <ul className="divide-y rounded-lg border bg-card">
            {articles.map((article) => (
                <li
                    key={article.id}
                    className="flex flex-col md:flex-row md:items-start"
                >
                    <details className="min-w-0 flex-1">
                        <summary className="flex min-h-14 cursor-pointer items-center gap-3 px-4 py-3">
                            <span className="min-w-0 flex-1">
                                <PersonCell
                                    name={article.title}
                                    note={article.category}
                                />
                            </span>
                            <VisibilityBadge visibility={article.visibility} />
                            {article.is_pinned && (
                                <Pin
                                    className="size-4 shrink-0 text-muted-foreground"
                                    aria-label={t('info.pinned')}
                                />
                            )}
                        </summary>
                        <p className="max-w-prose px-4 pb-4 text-sm leading-relaxed break-words whitespace-pre-line">
                            {article.body}
                        </p>
                    </details>
                    {options && (
                        <div className="flex gap-2 px-4 pb-3 md:py-3">
                            <ArticleActions options={options} item={article} />
                        </div>
                    )}
                </li>
            ))}
        </ul>
    );
}

const documentColumns = (
    options: InfoOptions | null,
): Column<DocumentRow>[] => [
    {
        header: t('info.title'),
        primary: true,
        cell: (row) => (
            <div className="space-y-1">
                <PersonCell name={row.title} note={row.description} />
                <div className="flex flex-wrap gap-1.5">
                    {row.is_important && (
                        <ToneBadge tone="warning">
                            {t('info.important')}
                        </ToneBadge>
                    )}
                    <VisibilityBadge visibility={row.visibility} />
                </div>
            </div>
        ),
    },
    { header: t('common.category'), cell: (row) => row.category ?? '–' },
    {
        header: t('info.type'),
        className: 'whitespace-nowrap',
        cell: (row) =>
            [row.extension.toUpperCase(), row.has_file && row.size]
                .filter(Boolean)
                .join(', '),
    },
    {
        header: t('info.updated'),
        className: 'tabular-nums',
        cell: (row) => formatDate(row.updated_at),
    },
    {
        header: t('info.action'),
        cell: (row) => (
            // The rows change places after a change, so each popup belongs to one document.
            <div key={row.id} className="flex flex-wrap items-center gap-2">
                <FileButtons file={row} />
                {options && <DocumentActions options={options} item={row} />}
            </div>
        ),
    },
];

const contactColumns = (options: InfoOptions | null): Column<ContactItem>[] => [
    {
        header: t('common.name'),
        primary: true,
        cell: (row) => (
            <div className="space-y-1">
                <PersonCell name={row.name} />
                <VisibilityBadge visibility={row.visibility} />
            </div>
        ),
    },
    {
        header: t('info.phone'),
        cell: (row) => <PhoneLink phone={row.phone} />,
    },
    { header: t('info.extension'), cell: (row) => row.extension ?? '–' },
    {
        header: t('account.email_short'),
        cell: (row) => <EmailLink email={row.email} />,
    },
    ...(options
        ? [
              {
                  header: t('info.action'),
                  cell: (row: ContactItem) => (
                      <div key={row.id} className="flex flex-wrap gap-2">
                          <ContactActions options={options} item={row} />
                      </div>
                  ),
              },
          ]
        : []),
];

export default function InfoIndex({
    filters,
    categories,
    options,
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

            {!options &&
                articles.length + documents.length + contacts.length === 0 && (
                    <EmptyState />
                )}

            {(options || articles.length > 0) && (
                <Section
                    title={t('info.articles')}
                    action={options && <AddArticleDialog options={options} />}
                >
                    {articles.length === 0 ? (
                        <EmptyState />
                    ) : (
                        <ArticleList articles={articles} options={options} />
                    )}
                </Section>
            )}

            {(options || documents.length > 0) && (
                <Section
                    title={t('info.documents')}
                    action={options && <AddDocumentDialog options={options} />}
                >
                    <DataTable
                        caption={t('info.documents')}
                        rows={documents}
                        busy={busy}
                        columns={documentColumns(options)}
                    />
                </Section>
            )}

            {(options || contacts.length > 0) && (
                <Section
                    title={t('info.contacts')}
                    action={options && <AddContactDialog options={options} />}
                >
                    <DataTable
                        caption={t('info.contacts')}
                        rows={contacts}
                        busy={busy}
                        columns={contactColumns(options)}
                    />
                </Section>
            )}
        </div>
    );
}

InfoIndex.layout = { title: t('nav.information') };
