import { Head } from '@inertiajs/react';
import { Paperclip } from 'lucide-react';
import {
    AddAnnouncementDialog,
    DeleteAnnouncementButton,
    EditAnnouncementDialog,
    WhatsAppButton,
} from '@/components/announcements/announcement-actions';
import type {
    AnnouncementDetails,
    AnnouncementOptions,
} from '@/components/announcements/announcement-fields';
import { ToneBadge } from '@/components/badges';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { MonthGroups } from '@/components/month-groups';
import { Pagination } from '@/components/pagination';
import { Section } from '@/components/section';
import { formatDate } from '@/lib/dates';
import { t } from '@/lib/i18n';
import type { Paginated } from '@/types';

type Props = {
    announcements: Paginated<AnnouncementDetails & { author: string | null }>;
    options: AnnouncementOptions;
    templates: {
        name: string;
        heading: string | null;
        body: string;
        is_default: boolean;
    }[];
};

function FileLinks({ files }: { files: AnnouncementDetails['files'] }) {
    return (
        <ul className="mt-1.5 space-y-1 text-sm">
            {files.map((file) => (
                <li key={file.id}>
                    <a
                        href={file.url}
                        target="_blank"
                        rel="noreferrer"
                        className="inline-flex items-start gap-1.5 text-primary underline-offset-4 hover:underline"
                    >
                        <Paperclip
                            className="mt-0.5 size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span className="min-w-0 break-all">
                            {file.name} ({file.size})
                        </span>
                    </a>
                </li>
            ))}
        </ul>
    );
}

function ActionFor({ announcement }: { announcement: AnnouncementDetails }) {
    const { action_for: actionFor, staff } = announcement;

    if (actionFor === 'none') {
        return '–';
    }

    if (actionFor === 'all') {
        return t('announcements.action_for.all');
    }

    return (
        <details className="text-sm">
            <summary className="cursor-pointer">
                {t('announcements.staff_chosen', { count: staff.length })}
            </summary>
            <ul className="mt-1 space-y-1">
                {staff.map(({ id, name }) => (
                    <li key={id}>{name}</li>
                ))}
            </ul>
        </details>
    );
}

export default function AnnouncementsIndex({
    announcements,
    templates,
    options,
}: Props) {
    return (
        <div className="space-y-8">
            <Head title={t('nav.announcements')} />
            <Section
                title={t('announcements.history')}
                action={<AddAnnouncementDialog options={options} />}
            >
                {announcements.data.length === 0 ? (
                    <EmptyState />
                ) : (
                    <MonthGroups
                        items={announcements.data}
                        dateOf={(row) => row.date}
                        isFirstPage={announcements.current_page === 1}
                    >
                        {(group, month) => (
                            <DataTable
                                caption={`${t('announcements.history')}: ${month}`}
                                rows={group}
                                columns={[
                                    {
                                        header: t('announcements.title'),
                                        primary: true,
                                        cell: (row) => (
                                            <div className="max-w-prose">
                                                <p className="font-medium">
                                                    {row.title}
                                                </p>
                                                <p className="line-clamp-3 text-sm break-words whitespace-pre-line text-muted-foreground">
                                                    {row.body}
                                                </p>
                                                <FileLinks files={row.files} />
                                            </div>
                                        ),
                                    },
                                    {
                                        header: t('announcements.type_label'),
                                        cell: (row) =>
                                            t(`announcements.type.${row.type}`),
                                    },
                                    {
                                        header: t('common.date'),
                                        className: 'tabular-nums',
                                        cell: (row) => formatDate(row.date),
                                    },
                                    {
                                        header: t(
                                            'announcements.action_for_label',
                                        ),
                                        cell: (row) => (
                                            <ActionFor announcement={row} />
                                        ),
                                    },
                                    {
                                        header: t('announcements.author'),
                                        cell: (row) => row.author ?? '–',
                                    },
                                    {
                                        header: t('announcements.action'),
                                        cell: (row) => (
                                            // The rows change places after a change, so each popup belongs to one announcement.
                                            <div
                                                key={row.id}
                                                className="flex flex-wrap gap-2"
                                            >
                                                <WhatsAppButton
                                                    announcement={row}
                                                />
                                                <EditAnnouncementDialog
                                                    options={options}
                                                    announcement={row}
                                                />
                                                <DeleteAnnouncementButton
                                                    announcement={row}
                                                />
                                            </div>
                                        ),
                                    },
                                ]}
                            />
                        )}
                    </MonthGroups>
                )}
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
