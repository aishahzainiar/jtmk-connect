import { Head } from '@inertiajs/react';
import { ToneBadge, type Tone } from '@/components/badges';
import { DataTable } from '@/components/data-table';
import { Pagination } from '@/components/pagination';
import { PersonCell } from '@/components/person-cell';
import { Section } from '@/components/section';
import { formatDate } from '@/lib/dates';
import { t } from '@/lib/i18n';
import type { Paginated } from '@/types';

type Status = 'draft' | 'prepared' | 'handed_off' | 'confirmed';

type Props = {
    announcements: Paginated<{
        title: string;
        type: string;
        date: string;
        status: Status;
        author: string | null;
    }>;
    templates: {
        name: string;
        heading: string | null;
        body: string;
        is_default: boolean;
    }[];
};

const tones: Record<Status, Tone> = {
    draft: 'neutral',
    prepared: 'neutral',
    handed_off: 'warning',
    confirmed: 'good',
};

export default function AnnouncementsIndex({
    announcements,
    templates,
}: Props) {
    return (
        <div className="space-y-8">
            <Head title={t('nav.announcements')} />
            <Section title={t('announcements.history')}>
                <DataTable
                    caption={t('announcements.history')}
                    rows={announcements.data}
                    columns={[
                        {
                            header: t('announcements.title'),
                            primary: true,
                            cell: (row) => <PersonCell name={row.title} />,
                        },
                        {
                            header: t('announcements.type_label'),
                            cell: (row) => t(`announcements.type.${row.type}`),
                        },
                        {
                            header: t('common.date'),
                            className: 'tabular-nums',
                            cell: (row) => formatDate(row.date),
                        },
                        {
                            header: t('common.status'),
                            cell: (row) => (
                                <ToneBadge tone={tones[row.status]}>
                                    {t(`announcements.status.${row.status}`)}
                                </ToneBadge>
                            ),
                        },
                        {
                            header: t('announcements.author'),
                            cell: (row) => row.author ?? '–',
                        },
                    ]}
                />
                <Pagination page={announcements} />
            </Section>
            <Section title={t('announcements.templates')}>
                <div className="divide-y rounded-lg border bg-card">
                    {templates.map((template) => (
                        <details key={template.name}>
                            <summary className="flex min-h-12 cursor-pointer items-center gap-3 px-4 py-3 font-medium">
                                <span className="flex-1">{template.name}</span>
                                {template.is_default && (
                                    <ToneBadge>
                                        {t('announcements.default')}
                                    </ToneBadge>
                                )}
                            </summary>
                            <p className="px-4 pb-4 text-sm leading-relaxed break-words whitespace-pre-wrap">
                                {[template.heading, template.body]
                                    .filter(Boolean)
                                    .join('\n\n')}
                            </p>
                        </details>
                    ))}
                </div>
            </Section>
        </div>
    );
}

AnnouncementsIndex.layout = { title: t('nav.announcements') };
