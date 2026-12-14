import { Head } from '@inertiajs/react';
import { ToneBadge } from '@/components/badges';
import { DataTable, type Column } from '@/components/data-table';
import { FilterBar, SearchFilter, SelectFilter } from '@/components/filters';
import { Pagination } from '@/components/pagination';
import { EmailLink, PersonCell, PhoneLink } from '@/components/person-cell';
import { AddStaffDialog } from '@/components/staff/add-staff-dialog';
import { DeleteStaffButton } from '@/components/staff/delete-staff-button';
import { EditStaffDialog } from '@/components/staff/edit-staff-dialog';
import { StaffAvatar } from '@/components/staff/staff-avatar';
import type {
    StaffDetails,
    StaffOptions,
} from '@/components/staff/staff-fields';
import { useFilters } from '@/hooks/use-filters';
import { t } from '@/lib/i18n';
import staffRoutes from '@/routes/staff';
import type { Paginated } from '@/types';

type Staff = Omit<StaffDetails, 'unit_id' | 'date_of_birth' | 'expertise'> & {
    unit: string;
};

/** What people who may edit staff receive. */
type ManagedStaff = StaffDetails & {
    id: number;
    unit: string;
    account: 'none' | 'active' | 'inactive';
};

type Props = StaffOptions & {
    filters: {
        search: string | null;
        unit: string | number | null;
        designation: string | null;
    };
    canCreate: boolean;
    canDelete: boolean;
} & (
        | { isManager: true; staff: Paginated<ManagedStaff> }
        | { isManager: false; staff: Paginated<Staff> }
    );

const columns: Column<Staff>[] = [
    {
        header: t('common.name'),
        primary: true,
        cell: (row) => (
            <div className="flex items-start gap-3">
                <StaffAvatar name={row.full_name} photo={row.photo} />
                <div className="min-w-0">
                    <PersonCell
                        name={row.full_name}
                        note={[row.position, row.designation]
                            .filter(Boolean)
                            .join(', ')}
                    />
                </div>
            </div>
        ),
    },
    {
        header: t('staff.number'),
        className: 'whitespace-nowrap tabular-nums',
        cell: (row) => row.staff_no,
    },
    { header: t('staff.unit'), cell: (row) => row.unit },
    {
        header: t('staff.emails'),
        cell: (row) => (
            <div className="grid gap-1">
                {(row.email || !row.official_email) && (
                    <EmailLink email={row.email} />
                )}
                {row.official_email && <EmailLink email={row.official_email} />}
            </div>
        ),
    },
    {
        header: t('staff.phone'),
        className: 'whitespace-nowrap',
        cell: (row) => <PhoneLink phone={row.phone} />,
    },
];

const managerColumns = (
    options: StaffOptions,
    canDelete: boolean,
): Column<ManagedStaff>[] => [
    ...columns,
    {
        header: t('staff.account'),
        cell: (row) => (
            <ToneBadge tone={row.account === 'active' ? 'good' : 'neutral'}>
                {t(`staff.account_status.${row.account}`)}
            </ToneBadge>
        ),
    },
    {
        header: t('staff.action'),
        cell: (row) => (
            // The rows change places after a change, so each popup belongs to one person.
            <div key={row.id} className="flex flex-wrap gap-2">
                <EditStaffDialog staff={row} options={options} />
                {canDelete && <DeleteStaffButton staff={row} />}
            </div>
        ),
    },
];

export default function StaffIndex({
    filters,
    units,
    designations,
    positions,
    tracks,
    isManager,
    canCreate,
    canDelete,
    staff,
}: Props) {
    const options = { units, designations, positions, tracks };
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
                {canCreate && <AddStaffDialog options={options} />}
            </div>
            {isManager ? (
                <DataTable
                    caption={t('nav.staff')}
                    rows={staff.data}
                    busy={busy}
                    columns={managerColumns(options, canDelete)}
                />
            ) : (
                <DataTable
                    caption={t('nav.staff')}
                    rows={staff.data}
                    busy={busy}
                    columns={columns}
                />
            )}
            <Pagination page={staff} />
        </div>
    );
}

StaffIndex.layout = { title: t('nav.staff') };
