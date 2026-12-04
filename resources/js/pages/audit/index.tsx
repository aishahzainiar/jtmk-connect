import { Head } from '@inertiajs/react';
import { AuditTable, type AuditEntry } from '@/components/audit-table';
import { DateFilter, FilterBar, SelectFilter } from '@/components/filters';
import { Pagination } from '@/components/pagination';
import { useFilters } from '@/hooks/use-filters';
import { t } from '@/lib/i18n';
import audit from '@/routes/audit';
import type { Paginated } from '@/types';

type Props = {
    filters: { event: string | null; user: string | null; date: string | null };
    events: string[];
    users: { id: number; name: string }[];
    entries: Paginated<AuditEntry>;
};

export default function AuditIndex({ filters, events, users, entries }: Props) {
    const { apply, busy } = useFilters(audit.index.url(), filters);

    return (
        <div className="space-y-5">
            <Head title={t('nav.audit')} />
            <FilterBar>
                <SelectFilter
                    label={t('audit.action')}
                    value={filters.event}
                    options={events.map((event) => ({
                        value: event,
                        label: t(`audit.event.${event}`),
                    }))}
                    onChange={(event) => apply({ event })}
                />
                <SelectFilter
                    label={t('audit.who')}
                    value={filters.user}
                    options={users.map(({ id, name }) => ({
                        value: String(id),
                        label: name,
                    }))}
                    onChange={(user) => apply({ user })}
                />
                <DateFilter
                    value={filters.date ?? ''}
                    onChange={(date) => apply({ date })}
                    clearable
                />
            </FilterBar>
            <AuditTable
                caption={t('nav.audit')}
                entries={entries.data}
                busy={busy}
                empty={t('audit.empty')}
            />
            <Pagination page={entries} />
        </div>
    );
}

AuditIndex.layout = { title: t('nav.audit') };
