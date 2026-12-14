import { DataTable, type Column } from '@/components/data-table';
import { PersonCell } from '@/components/person-cell';
import { Section } from '@/components/section';
import { awayOf, reasonsOf, type StaffFigures } from '@/lib/attendance-figures';
import { t } from '@/lib/i18n';

const columns: Column<StaffFigures>[] = [
    {
        header: t('attendance.staff'),
        primary: true,
        cell: (row) => <PersonCell name={row.name} />,
    },
    {
        header: t('dashboard.series.leave'),
        className: 'tabular-nums',
        cell: (row) => t('common.days', { count: row.leave }),
    },
    {
        header: t('dashboard.series.movement'),
        className: 'tabular-nums',
        cell: (row) => t('common.days', { count: row.movement }),
    },
    {
        header: t('attendance.total'),
        className: 'font-medium tabular-nums',
        cell: (row) => t('common.days', { count: awayOf(row) }),
    },
    {
        header: t('attendance.reasons'),
        cell: reasonsOf,
    },
];

/** Everybody who was away in a month. Only for administrators. */
export function StaffSummary({ staff }: { staff: StaffFigures[] }) {
    return (
        <Section title={t('attendance.by_staff')}>
            <DataTable
                caption={t('attendance.by_staff')}
                columns={columns}
                rows={staff}
                empty={t('attendance.nobody_away')}
            />
        </Section>
    );
}
