import { Head } from '@inertiajs/react';
import { ToneBadge } from '@/components/badges';
import { DataTable, type Column } from '@/components/data-table';
import { FilterBar, SearchFilter, SelectFilter } from '@/components/filters';
import { Pagination } from '@/components/pagination';
import { EmailLink, PersonCell, PhoneLink } from '@/components/person-cell';
import { AddStaffDialog } from '@/components/staff/add-staff-dialog';
import { useFilters } from '@/hooks/use-filters';
import { t } from '@/lib/i18n';
import staffRoutes from '@/routes/staff';
import type { Paginated } from '@/types';

type Staff = {
    staff_no: string;
    full_name: string;
    designation: string;
    position: string | null;
    unit: string | null;
    email: string | null;
    phone: string | null;
    /** The last two are sent to managers only. */
    employment_status?: string;
    account?: 'none' | 'active' | 'inactive';
};

type Props = {
    filters: {
        search: string | null;
        unit: string | number | null;
        designation: string | null;
    };
    units: { id: number; name: string }[];
    designations: string[];
    isManager: boolean;
    canCreate: boolean;
    statuses: string[];
    staff: Paginated<Staff>;
};

const columns: Column<Staff>[] = [
    {
        header: t('common.name'),
        primary: true,
        cell: (row) => (
            <PersonCell
                name={row.full_name}
                note={[row.position, row.designation]
                    .filter(Boolean)
                    .join(', ')}
            />
        ),
    },
    {
        header: t('staff.number'),
        className: 'whitespace-nowrap tabular-nums',
        cell: (row) => row.staff_no,
    },
    { header: t('staff.unit'), cell: (row) => row.unit ?? '–' },
    {
        header: t('staff.email'),
        cell: (row) => <EmailLink email={row.email} />,
    },
    {
        header: t('staff.phone'),
        className: 'whitespace-nowrap',
        cell: (row) => <PhoneLink phone={row.phone} />,
    },
];

const managerColumns: Column<Staff>[] = [
    {
        header: t('staff.employment'),
        cell: (row) => t(`staff.employment_status.${row.employment_status}`),
    },
    {
        header: t('staff.account'),
        cell: (row) => (
            <ToneBadge tone={row.account === 'active' ? 'good' : 'neutral'}>
                {t(`staff.account_status.${row.account}`)}
            </ToneBadge>
        ),
    },
];

export default function StaffIndex({
    filters,
    units,
    designations,
    isManager,
    canCreate,
    statuses,
    staff,
}: Props) {
    const unit = filters.unit?.toString();
    const { apply, busy } = useFilters(staffRoutes.index.url(), {
        ...filters,
        unit,
    });

    return (
        <div className="space-y-5">
            <Head title={t('nav.staff')} />
            <div className="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <FilterBar>
                    <SearchFilter
                        label={t('staff.search')}
                        value={filters.search}
                        onChange={(search) => apply({ search }, 350)}
                    />
                    <SelectFilter
                        label={t('staff.unit')}
                        value={unit}
                        options={units.map(({ id, name }) => ({
                            value: String(id),
                            label: name,
                        }))}
                        onChange={(value) => apply({ unit: value })}
                    />
                    <SelectFilter
                        label={t('staff.designation')}
                        value={filters.designation}
                        options={designations.map((name) => ({
                            value: name,
                            label: name,
                        }))}
                        onChange={(designation) => apply({ designation })}
                    />
                </FilterBar>
                {canCreate && (
                    <AddStaffDialog
                        units={units}
                        designations={designations}
                        statuses={statuses}
                    />
                )}
            </div>
            <DataTable
                caption={t('nav.staff')}
                rows={staff.data}
                busy={busy}
                columns={isManager ? [...columns, ...managerColumns] : columns}
            />
            <Pagination page={staff} />
        </div>
    );
}

StaffIndex.layout = { title: t('nav.staff') };
