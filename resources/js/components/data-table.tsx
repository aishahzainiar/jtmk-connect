import type { ReactNode } from 'react';
import { EmptyState } from '@/components/empty-state';
import { cn } from '@/lib/utils';

export type Column<T> = {
    header: string;
    cell: (row: T) => ReactNode;
    /** Shown as the heading of each card on phones. */
    primary?: boolean;
    className?: string;
};

/** A table on wide screens and a list of cards on phones. */
export function DataTable<T>({
    caption,
    columns,
    rows,
    busy = false,
    empty,
}: {
    caption: string;
    columns: Column<T>[];
    rows: T[];
    busy?: boolean;
    empty?: string;
}) {
    if (rows.length === 0) {
        return <EmptyState title={empty} />;
    }

    const primary = columns.filter((column) => column.primary);
    const rest = columns.filter((column) => !column.primary);

    return (
        <div
            aria-busy={busy}
            className={cn('transition-opacity', busy && 'opacity-60')}
        >
            <div className="hidden overflow-x-auto rounded-lg border bg-card md:block">
                <table className="w-full text-sm">
                    <caption className="sr-only">{caption}</caption>
                    <thead className="border-b bg-muted text-left text-muted-foreground">
                        <tr>
                            {columns.map((column) => (
                                <th
                                    key={column.header}
                                    scope="col"
                                    className="px-4 py-2.5 font-medium whitespace-nowrap"
                                >
                                    {column.header}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {rows.map((row, index) => (
                            <tr key={index}>
                                {columns.map((column) => (
                                    <td
                                        key={column.header}
                                        className={cn(
                                            'px-4 py-3 align-top',
                                            column.className,
                                        )}
                                    >
                                        {column.cell(row)}
                                    </td>
                                ))}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            <ul className="space-y-3 md:hidden" aria-label={caption}>
                {rows.map((row, index) => (
                    <li key={index} className="rounded-lg border bg-card p-4">
                        {primary.map((column) => (
                            <div key={column.header}>{column.cell(row)}</div>
                        ))}
                        <dl className="mt-3 grid grid-cols-[minmax(6rem,auto)_1fr] gap-x-4 gap-y-2 text-sm">
                            {rest
                                .map((column) => ({
                                    header: column.header,
                                    value: column.cell(row),
                                }))
                                // Cards have no columns to line up, so empty values are left out.
                                .filter(({ value }) => value !== '–')
                                .map(({ header, value }) => (
                                    <div
                                        key={header}
                                        className="col-span-2 grid grid-cols-subgrid items-center"
                                    >
                                        <dt className="text-muted-foreground">
                                            {header}
                                        </dt>
                                        <dd className="min-w-0 break-words">
                                            {value}
                                        </dd>
                                    </div>
                                ))}
                        </dl>
                    </li>
                ))}
            </ul>
        </div>
    );
}
