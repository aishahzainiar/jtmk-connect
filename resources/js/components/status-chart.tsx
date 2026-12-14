import {
    Bar,
    BarChart,
    CartesianGrid,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import { t } from '@/lib/i18n';

/** Checked for colour-blind separation in this order. Pending is always on top. */
const series = [
    { key: 'leave', colour: '#2563EB' },
    { key: 'movement', colour: '#0D9488' },
    { key: 'pending', colour: '#B45309' },
] as const;

export type StatusRow = {
    /** Short text under the column. */
    tick: string;
    /** Full text in the tooltip and the table. */
    label: string;
    present: number;
    leave: number;
    movement: number;
    /** Left out where unverified records are not shown. */
    pending?: number;
};

const seriesOf = (row?: StatusRow) =>
    series.filter(({ key }) => row?.[key] !== undefined);

function ChartTooltip({
    active,
    payload,
}: {
    active?: boolean;
    payload?: readonly { payload: StatusRow }[];
}) {
    const row = payload?.[0]?.payload;

    if (!active || !row) {
        return null;
    }

    return (
        <div className="rounded-md border bg-popover p-3 text-sm shadow-md">
            <p className="mb-2 font-medium">{row.label}</p>
            <dl className="grid grid-cols-[auto_auto] gap-x-6 gap-y-1">
                {seriesOf(row)
                    .reverse()
                    .map(({ key, colour }) => (
                        <div key={key} className="contents">
                            <dt className="flex items-center gap-2 text-muted-foreground">
                                <span
                                    className="size-2.5 rounded-xs"
                                    style={{ backgroundColor: colour }}
                                />
                                {t(`dashboard.series.${key}`)}
                            </dt>
                            <dd className="text-right font-medium tabular-nums">
                                {row[key]}
                            </dd>
                        </div>
                    ))}
                <dt className="text-muted-foreground">
                    {t('dashboard.series.present')}
                </dt>
                <dd className="text-right font-medium tabular-nums">
                    {row.present}
                </dd>
            </dl>
        </div>
    );
}

/** Staff away from the office, stacked by reason, with the same numbers as a table. */
export function StatusChart({
    rows,
    caption,
    firstColumn,
}: {
    rows: StatusRow[];
    caption: string;
    firstColumn: string;
}) {
    const shown = seriesOf(rows[0]);

    return (
        <div className="rounded-lg border bg-card p-4">
            <ul className="mb-4 flex flex-wrap gap-x-5 gap-y-1 text-sm text-muted-foreground">
                {shown.map(({ key, colour }) => (
                    <li key={key} className="flex items-center gap-2">
                        <span
                            className="size-2.5 rounded-xs"
                            style={{ backgroundColor: colour }}
                            aria-hidden="true"
                        />
                        {t(`dashboard.series.${key}`)}
                    </li>
                ))}
            </ul>
            <div className="h-56" aria-hidden="true">
                <ResponsiveContainer width="100%" height="100%">
                    <BarChart
                        data={rows}
                        margin={{ top: 4, right: 0, bottom: 0, left: -20 }}
                        accessibilityLayer={false}
                    >
                        <CartesianGrid
                            vertical={false}
                            stroke="var(--border)"
                        />
                        <XAxis
                            dataKey="tick"
                            tickLine={false}
                            axisLine={{ stroke: 'var(--input)' }}
                            tick={{
                                fill: 'var(--muted-foreground)',
                                fontSize: 12,
                            }}
                        />
                        <YAxis
                            allowDecimals={false}
                            tickLine={false}
                            axisLine={false}
                            tick={{
                                fill: 'var(--muted-foreground)',
                                fontSize: 12,
                            }}
                        />
                        <Tooltip
                            cursor={{ fill: 'var(--accent)' }}
                            content={<ChartTooltip />}
                            isAnimationActive={false}
                        />
                        {shown.map(({ key, colour }, index) => (
                            <Bar
                                key={key}
                                dataKey={key}
                                stackId="away"
                                fill={colour}
                                stroke="var(--card)"
                                strokeWidth={1}
                                maxBarSize={24}
                                radius={
                                    index === shown.length - 1
                                        ? [4, 4, 0, 0]
                                        : 0
                                }
                                isAnimationActive={false}
                            />
                        ))}
                    </BarChart>
                </ResponsiveContainer>
            </div>
            <details className="mt-3 text-sm">
                <summary className="flex min-h-11 w-fit cursor-pointer items-center text-primary md:min-h-8">
                    {t('common.show_table')}
                </summary>
                <div className="overflow-x-auto">
                    <table className="w-full text-right tabular-nums">
                        <caption className="sr-only">{caption}</caption>
                        <thead className="border-b text-muted-foreground">
                            <tr>
                                <th
                                    scope="col"
                                    className="py-2 text-left font-medium"
                                >
                                    {firstColumn}
                                </th>
                                {[
                                    'present',
                                    ...shown.map(({ key }) => key),
                                ].map((key) => (
                                    <th
                                        key={key}
                                        scope="col"
                                        className="py-2 pl-3 font-medium"
                                    >
                                        {t(`dashboard.series.${key}`)}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {rows.map((row) => (
                                <tr key={row.label}>
                                    <th
                                        scope="row"
                                        className="py-2 text-left font-normal"
                                    >
                                        {row.label}
                                    </th>
                                    <td>{row.present}</td>
                                    {shown.map(({ key }) => (
                                        <td key={key}>{row[key]}</td>
                                    ))}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </details>
        </div>
    );
}
