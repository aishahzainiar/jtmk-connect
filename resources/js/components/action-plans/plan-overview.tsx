import { t } from '@/lib/i18n';
import { planStatuses, type PlanSummary } from '@/types/action-plans';

/** The figures of a year, for the people who see every program. */
export function PlanOverview({ summary }: { summary: PlanSummary }) {
    const tiles = [
        { label: t('action_plans.total'), value: summary.total },
        ...planStatuses.map((status) => ({
            label: t(`action_plans.status.${status}`),
            value: summary.statuses[status],
        })),
    ];
    const progress = summary.documents.flatMap(
        ({ kind, needed, verified, hardcopy }) => [
            { key: kind, value: verified, needed },
            { key: `${kind}_hardcopy`, value: hardcopy, needed },
        ],
    );

    return (
        <div className="space-y-3">
            <dl className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                {tiles.map(({ label, value }) => (
                    <div key={label} className="rounded-lg border bg-card p-4">
                        <dt className="text-sm text-muted-foreground">
                            {label}
                        </dt>
                        <dd className="text-3xl font-semibold tracking-tight text-navy">
                            {value}
                        </dd>
                    </div>
                ))}
            </dl>
            <dl className="grid gap-x-8 gap-y-4 rounded-lg border bg-card p-4 sm:grid-cols-2">
                {progress.map(({ key, value, needed }) => (
                    <div key={key}>
                        <div className="flex justify-between gap-4 text-sm">
                            <dt>{t(`action_plans.progress.${key}`)}</dt>
                            <dd className="font-medium tabular-nums">
                                {value} / {needed}
                            </dd>
                        </div>
                        <div
                            className="mt-1.5 h-2 overflow-hidden rounded-sm bg-muted"
                            aria-hidden="true"
                        >
                            <div
                                className="h-full bg-primary"
                                style={{
                                    width: `${needed === 0 ? 0 : (value / needed) * 100}%`,
                                }}
                            />
                        </div>
                    </div>
                ))}
            </dl>
        </div>
    );
}
