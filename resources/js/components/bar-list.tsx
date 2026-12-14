export type BarItem = {
    name: string;
    value: number;
    /** When the number alone is not enough, for example "12%". */
    text?: string;
    note?: string;
};

/** One bar for each name, compared with the longest. Not in the colour of leave or movement. */
export function BarList({ items }: { items: BarItem[] }) {
    const highest = Math.max(1, ...items.map(({ value }) => value));

    return (
        <dl className="space-y-4 rounded-lg border bg-card p-4">
            {items.map(({ name, value, text, note }) => (
                <div key={name}>
                    <div className="flex justify-between gap-4 text-sm">
                        <dt className="min-w-0 break-words">{name}</dt>
                        <dd className="shrink-0 font-medium tabular-nums">
                            {text ?? value}
                        </dd>
                    </div>
                    <div
                        className="mt-1.5 h-2 rounded-r-sm bg-primary"
                        style={{ width: `${(value / highest) * 100}%` }}
                        aria-hidden="true"
                    />
                    {note && (
                        <dd className="mt-1 text-sm text-muted-foreground">
                            {note}
                        </dd>
                    )}
                </div>
            ))}
        </dl>
    );
}
