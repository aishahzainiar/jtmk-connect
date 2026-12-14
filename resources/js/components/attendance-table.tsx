import type { ReactNode } from 'react';
import { CategoryLabel } from '@/components/badges';
import { DataTable, type Column } from '@/components/data-table';
import { PersonCell } from '@/components/person-cell';
import { formatRange, formatTimes } from '@/lib/dates';
import { t } from '@/lib/i18n';
import type { AttendanceRecord } from '@/types';

const columns: Column<AttendanceRecord>[] = [
    {
        header: t('attendance.staff'),
        primary: true,
        cell: (row) => <PersonCell name={row.staff_name} note={row.position} />,
    },
    {
        header: t('common.category'),
        cell: (row) => <CategoryLabel category={row.category} />,
    },
    {
        header: t('attendance.period'),
        className: 'whitespace-nowrap tabular-nums',
        cell: (row) => formatRange(row.start_date, row.end_date),
    },
    {
        header: t('attendance.time'),
        className: 'whitespace-nowrap tabular-nums',
        cell: (row) => formatTimes(row.start_time, row.end_time),
    },
    {
        header: t('attendance.details'),
        cell: (row) => row.details ?? '–',
    },
];

export function AttendanceTable({
    caption,
    rows,
    busy = false,
    empty,
    actions,
}: {
    caption: string;
    rows: AttendanceRecord[];
    busy?: boolean;
    empty?: string;
    /** Buttons on every row, for people who manage the records. */
    actions?: (row: AttendanceRecord) => ReactNode;
}) {
    return (
        <DataTable
            caption={caption}
            rows={rows}
            busy={busy}
            empty={empty}
            columns={
                actions
                    ? [
                          ...columns,
                          { header: t('attendance.action'), cell: actions },
                      ]
                    : columns
            }
        />
    );
}
