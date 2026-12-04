import { Head } from '@inertiajs/react';
import { CategoryLabel, ToneBadge } from '@/components/badges';
import { DataTable } from '@/components/data-table';
import { Section } from '@/components/section';
import { weekdayNames } from '@/lib/dates';
import { t } from '@/lib/i18n';

type Category = {
    name: string;
    code: string;
    kind: 'present' | 'leave' | 'movement';
    colour: string;
    is_sensitive: boolean;
    is_exclusive: boolean;
    include_in_whatsapp: boolean;
    is_active: boolean;
};

type Props = {
    settings: {
        department_name: string;
        announcement_footer: string;
        medical_leave_visibility: 'generic' | 'hidden';
        whatsapp_merge_leave: boolean;
        /** ISO weekdays: 1 is Monday and 7 is Sunday. */
        working_days: number[];
    };
    categories: Category[];
};

/** 1 January 2024 was a Monday. */
const weekdays = weekdayNames(
    Array.from({ length: 7 }, (_, index) => `2024-01-0${index + 1}`),
);

const yesNo = (value: boolean) => t(value ? 'common.yes' : 'common.no');

export default function SystemIndex({ settings, categories }: Props) {
    const rows = [
        {
            label: t('system.department_name'),
            value: settings.department_name,
        },
        {
            label: t('system.working_days'),
            value: settings.working_days
                .map((day) => weekdays[day - 1])
                .join(', '),
        },
        {
            label: t('system.medical'),
            value: t(`system.medical_${settings.medical_leave_visibility}`),
        },
        {
            label: t('system.merge'),
            value: yesNo(settings.whatsapp_merge_leave),
        },
        {
            label: t('system.announcement_footer'),
            value: settings.announcement_footer,
        },
    ];

    return (
        <div className="space-y-8">
            <Head title={t('nav.system')} />
            <Section title={t('system.general')}>
                <dl className="divide-y rounded-lg border bg-card text-sm">
                    {rows.map(({ label, value }) => (
                        <div
                            key={label}
                            className="grid gap-1 p-4 sm:grid-cols-[18rem_1fr] sm:gap-4"
                        >
                            <dt className="text-muted-foreground">{label}</dt>
                            <dd className="whitespace-pre-line">{value}</dd>
                        </div>
                    ))}
                </dl>
            </Section>
            <Section title={t('system.categories')}>
                <DataTable
                    caption={t('system.categories')}
                    rows={categories}
                    columns={[
                        {
                            header: t('common.name'),
                            primary: true,
                            cell: (row) => (
                                <span className="font-medium">
                                    <CategoryLabel category={row} />
                                </span>
                            ),
                        },
                        { header: t('system.code'), cell: (row) => row.code },
                        {
                            header: t('system.kind_label'),
                            cell: (row) => t(`system.kind.${row.kind}`),
                        },
                        {
                            header: t('system.sensitive'),
                            cell: (row) => yesNo(row.is_sensitive),
                        },
                        {
                            header: t('system.exclusive'),
                            cell: (row) => yesNo(row.is_exclusive),
                        },
                        {
                            header: t('system.whatsapp'),
                            cell: (row) => yesNo(row.include_in_whatsapp),
                        },
                        {
                            header: t('common.status'),
                            cell: (row) => (
                                <ToneBadge
                                    tone={row.is_active ? 'good' : 'neutral'}
                                >
                                    {t(
                                        row.is_active
                                            ? 'users.active'
                                            : 'users.inactive',
                                    )}
                                </ToneBadge>
                            ),
                        },
                    ]}
                />
            </Section>
        </div>
    );
}

SystemIndex.layout = { title: t('nav.system') };
