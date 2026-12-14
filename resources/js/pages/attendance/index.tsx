import { Head } from '@inertiajs/react';
import { useState } from 'react';
import { AttendanceTable } from '@/components/attendance-table';
import {
    AddRecordDialog,
    RecordActions,
} from '@/components/attendance/record-actions';
import type { RecordOptions } from '@/components/attendance/record-fields';
import { EmptyState } from '@/components/empty-state';
import {
    DateFilter,
    FilterBar,
    SearchFilter,
    SelectFilter,
} from '@/components/filters';
import { Pagination } from '@/components/pagination';
import { Section } from '@/components/section';
import { StatusChart } from '@/components/status-chart';
import { useFilters } from '@/hooks/use-filters';
import { formatDate, formatDay, formatMonth } from '@/lib/dates';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import attendance from '@/routes/attendance';
import type { AttendanceRecord, Category, Paginated } from '@/types';

type Props = {
    filters: {
        date: string;
        category: string | null;
        search: string | null;
    };
    categories: Category[];
    /** A Super Admin: verifies, changes and deletes records. */
    isManager: boolean;
    /** Null for an account that cannot add a record. */
    options: RecordOptions | null;
    /** Not verified yet. Other people receive only their own. */
    waiting: { total: number; records: AttendanceRecord[] };
    /** Verified records only. */
    records: Paginated<AttendanceRecord>;
    /** Every working day of the month, up to today. */
    daily: {
        date: string;
        present: number;
        leave: number;
        movement: number;
    }[];
};

const views = ['movements', 'trend'] as const;

export default function AttendanceIndex({
    filters,
    categories,
    isManager,
    options,
    waiting,
    records,
    daily,
}: Props) {
    const [view, setView] = useState<(typeof views)[number]>('movements');
    const title = t('attendance.trend_title', {
        month: formatMonth(filters.date.slice(0, 7)),
    });
    const { apply, busy } = useFilters(attendance.index.url(), filters);

    return (
        <div className="space-y-5">
            <Head title={t('nav.attendance')} />
            <div
                role="group"
                aria-label={t('attendance.views')}
                className="flex gap-2 border-b"
            >
                {views.map((name) => (
                    <button
                        key={name}
                        type="button"
                        aria-pressed={view === name}
                        onClick={() => setView(name)}
                        className={cn(
                            '-mb-px min-h-11 border-b-2 px-3 text-sm font-medium outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                            view === name
                                ? 'border-primary text-primary'
                                : 'border-transparent text-muted-foreground hover:text-foreground',
                        )}
                    >
                        {t(`attendance.${name}`)}
                    </button>
                ))}
            </div>
            {view === 'movements' ? (
                <>
                    <div className="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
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
                        </FilterBar>
                        {options && (
                            <AddRecordDialog
                                options={options}
                                day={filters.date}
                            />
                        )}
                    </div>
                    {waiting.total > 0 && (
                        <Section
                            title={`${t('attendance.waiting')} (${waiting.total})`}
                            className="rounded-lg border border-dashed p-4"
                        >
                            <p className="text-sm text-muted-foreground">
                                {t(
                                    isManager
                                        ? 'attendance.waiting_hint'
                                        : 'attendance.waiting_own',
                                )}
                            </p>
                            <AttendanceTable
                                caption={t('attendance.waiting')}
                                rows={waiting.records}
                                actions={
                                    isManager && options
                                        ? (record) => (
                                              <RecordActions
                                                  key={record.id}
                                                  record={record}
                                                  options={options}
                                                  isWaiting
                                              />
                                          )
                                        : undefined
                                }
                            />
                        </Section>
                    )}
                    <AttendanceTable
                        caption={t('nav.attendance')}
                        rows={records.data}
                        busy={busy}
                        empty={t('attendance.empty')}
                        actions={
                            isManager && options
                                ? (record) => (
                                      <RecordActions
                                          key={record.id}
                                          record={record}
                                          options={options}
                                      />
                                  )
                                : undefined
                        }
                    />
                    <Pagination page={records} />
                </>
            ) : (
                <>
                    <FilterBar>
                        <DateFilter
                            value={filters.date}
                            onChange={(date) => apply({ date })}
                        />
                    </FilterBar>
                    <Section title={title}>
                        {daily.length === 0 ? (
                            <EmptyState
                                title={t('attendance.trend_empty')}
                                hint=""
                            />
                        ) : (
                            <StatusChart
                                caption={title}
                                firstColumn={t('common.date')}
                                rows={daily.map((row) => ({
                                    ...row,
                                    tick: formatDay(row.date),
                                    label: formatDate(row.date),
                                }))}
                            />
                        )}
                    </Section>
                </>
            )}
        </div>
    );
}

AttendanceIndex.layout = { title: t('nav.attendance') };
