import { Head } from '@inertiajs/react';
import { AttendanceTable } from '@/components/attendance-table';
import {
    DateFilter,
    FilterBar,
    SearchFilter,
    SelectFilter,
} from '@/components/filters';
import { Pagination } from '@/components/pagination';
import { useFilters } from '@/hooks/use-filters';
import { t } from '@/lib/i18n';
import attendance from '@/routes/attendance';
import type {
    AttendanceRecord,
    AttendanceStatus,
    Category,
    Paginated,
} from '@/types';

type Props = {
    filters: {
        date: string;
        category: string | null;
        search: string | null;
        status: string | null;
    };
    categories: Category[];
    /** Empty for staff, who only receive confirmed records. */
    statuses: AttendanceStatus[];
    records: Paginated<AttendanceRecord>;
};

export default function AttendanceIndex({
    filters,
    categories,
    statuses,
    records,
}: Props) {
    const { apply, busy } = useFilters(attendance.index.url(), filters);

    return (
        <div className="space-y-5">
            <Head title={t('nav.attendance')} />
            <FilterBar>
                <SearchFilter
                    label={t('attendance.search')}
                    value={filters.search}
                    onChange={(search) => apply({ search }, 350)}
                />
                <DateFilter
                    value={filters.date}
                    onChange={(date) => apply({ date })}
                />
                <SelectFilter
                    label={t('common.category')}
                    value={filters.category}
                    options={categories.map((category) => ({
                        value: category.code,
                        label: category.name,
                    }))}
                    onChange={(category) => apply({ category })}
                />
                {statuses.length > 0 && (
                    <SelectFilter
                        label={t('common.status')}
                        value={filters.status}
                        options={statuses.map((status) => ({
                            value: status,
                            label: t(`attendance.status.${status}`),
                        }))}
                        onChange={(status) => apply({ status })}
                    />
                )}
            </FilterBar>
            <AttendanceTable
                caption={t('nav.attendance')}
                rows={records.data}
                busy={busy}
                empty={t('attendance.empty')}
                showStatus={statuses.length > 0}
            />
            <Pagination page={records} />
        </div>
    );
}

AttendanceIndex.layout = { title: t('nav.attendance') };
