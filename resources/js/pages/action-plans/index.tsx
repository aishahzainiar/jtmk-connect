import { Head } from '@inertiajs/react';
import { CircleAlert, ListChecks, Pencil, Plus, Trash2 } from 'lucide-react';
import { DocumentCell } from '@/components/action-plans/document-cell';
import {
    PlanFields,
    ProgressFields,
} from '@/components/action-plans/plan-fields';
import { PlanOverview } from '@/components/action-plans/plan-overview';
import { ToneBadge, type Tone } from '@/components/badges';
import { ConfirmButton } from '@/components/confirm-button';
import { DataTable, type Column } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { FilterBar, SearchFilter, SelectFilter } from '@/components/filters';
import { FormDialog } from '@/components/form-dialog';
import { PdfButton } from '@/components/pdf-button';
import { Section } from '@/components/section';
import { useFilters } from '@/hooks/use-filters';
import { formatDate, formatMonth, formatRange } from '@/lib/dates';
import { t } from '@/lib/i18n';
import routes from '@/routes/action-plans';
import {
    planStatuses,
    type ActionPlan,
    type PlanDocument,
    type PlanStatus,
    type PlanSummary,
} from '@/types/action-plans';

type Person = { id: number; name: string };

type Props = {
    filters: {
        year: string;
        search: string | null;
        status: string | null;
        show: string | null;
    };
    years: number[];
    /** False for staff, who see only the programs they are in charge of. */
    seesEvery: boolean;
    /** A Super Admin: keeps the list and verifies documents. */
    isManager: boolean;
    /** Null for staff. */
    summary: PlanSummary | null;
    /** To choose the people in charge from. Empty for everyone but a Super Admin. */
    staff: Person[];
    plans: ActionPlan[];
};

const tones: Record<PlanStatus, Tone> = {
    planned: 'neutral',
    done: 'good',
    postponed: 'warning',
    cancelled: 'danger',
};

function PlanTitle({
    plan,
    isManager,
}: {
    plan: ActionPlan;
    isManager: boolean;
}) {
    const details = [
        ['committee', plan.committee],
        ['staff', plan.staff.map(({ name }) => name).join(', ')],
        ['kpi', plan.kpi],
        ['budget', plan.budget],
    ].filter(([, value]) => value);
    const showsTasks = plan.can_respond && !isManager && plan.tasks.length > 0;

    return (
        <div className="space-y-2">
            <p className="font-medium break-words">{plan.title}</p>
            <dl className="text-sm text-muted-foreground">
                {details.map(([key, value]) => (
                    <div key={key}>
                        <dt className="inline">{t(`action_plans.${key}`)}: </dt>
                        <dd className="inline break-words">{value}</dd>
                    </div>
                ))}
            </dl>
            {showsTasks && (
                <div className="rounded-md border border-amber-400 bg-amber-50 p-3 text-sm text-amber-900">
                    <p className="flex items-center gap-2 font-semibold">
                        <CircleAlert
                            className="size-4 shrink-0"
                            aria-hidden="true"
                        />
                        {t('action_plans.your_tasks')}
                    </p>
                    <ul className="mt-1 list-disc pl-6">
                        {plan.tasks.map((task) => (
                            <li key={task}>{t(`action_plans.task.${task}`)}</li>
                        ))}
                    </ul>
                </div>
            )}
            {isManager && plan.staff.length === 0 && (
                <p className="text-sm text-amber-900">
                    {t('action_plans.nobody')}
                </p>
            )}
        </div>
    );
}

function PlanActions({
    plan,
    staff,
    isManager,
}: {
    plan: ActionPlan;
    staff: Person[];
    isManager: boolean;
}) {
    const editTitle = t('info.edit_title', { title: plan.title });

    if (!isManager) {
        return (
            <FormDialog
                label={t('action_plans.update_status')}
                title={`${t('action_plans.update_status')}: ${plan.title}`}
                description={t('action_plans.update_status_hint')}
                submitLabel={t('account.save')}
                icon={<ListChecks aria-hidden="true" />}
                variant={plan.tasks.includes('status') ? 'default' : 'outline'}
                form={routes.progress.form(plan.id)}
                noValidate
            >
                {(errors) => <ProgressFields plan={plan} errors={errors} />}
            </FormDialog>
        );
    }

    return (
        <div className="flex flex-wrap gap-2">
            <FormDialog
                label={t('info.edit')}
                title={editTitle}
                description={t('staff.required_hint')}
                submitLabel={t('account.save')}
                icon={<Pencil aria-hidden="true" />}
                form={routes.update.form(plan.id)}
                noValidate
            >
                {(errors) => (
                    <PlanFields staff={staff} plan={plan} errors={errors} />
                )}
            </FormDialog>
            <ConfirmButton
                label={t('info.delete')}
                title={t('info.delete_title', { title: plan.title })}
                description={t('action_plans.delete_description')}
                form={routes.destroy.form(plan.id)}
                variant="destructive"
                icon={<Trash2 aria-hidden="true" />}
            />
        </div>
    );
}

function columnsFor({
    staff,
    isManager,
    plans,
}: Pick<Props, 'staff' | 'isManager' | 'plans'>): Column<ActionPlan>[] {
    const documentColumn = (
        kind: PlanDocument['kind'],
    ): Column<ActionPlan> => ({
        header: t(`action_plans.kind.${kind}`),
        className: 'min-w-48',
        // The same text as DataTable leaves out on phones.
        cell: (plan) => {
            const document = plan.documents.find((item) => item.kind === kind)!;

            return !document.is_needed && !document.file ? (
                '–'
            ) : (
                <DocumentCell
                    key={plan.id}
                    plan={plan}
                    document={document}
                    isManager={isManager}
                />
            );
        },
    });

    return [
        {
            header: t('action_plans.title'),
            primary: true,
            className: 'min-w-64',
            cell: (plan) => <PlanTitle plan={plan} isManager={isManager} />,
        },
        {
            header: t('action_plans.date'),
            cell: (plan) => formatRange(plan.start_date, plan.end_date),
        },
        {
            header: t('common.status'),
            className: 'min-w-40',
            cell: (plan) => (
                <div className="space-y-1">
                    <ToneBadge tone={tones[plan.status]}>
                        {t(`action_plans.status.${plan.status}`)}
                    </ToneBadge>
                    {plan.postponed_to && (
                        <p className="text-sm">
                            {t('action_plans.new_date', {
                                date: formatDate(plan.postponed_to),
                            })}
                        </p>
                    )}
                    {plan.note && (
                        <p className="text-sm break-words text-muted-foreground">
                            {plan.note}
                        </p>
                    )}
                </div>
            ),
        },
        documentColumn('proposal'),
        documentColumn('report'),
        // An Admin only reads, unless they are in charge of something.
        ...(plans.some(({ can_respond }) => can_respond)
            ? [
                  {
                      header: t('info.action'),
                      cell: (plan: ActionPlan) =>
                          plan.can_respond ? (
                              <PlanActions
                                  key={plan.id}
                                  plan={plan}
                                  staff={staff}
                                  isManager={isManager}
                              />
                          ) : (
                              '–'
                          ),
                  },
              ]
            : []),
    ];
}

export default function ActionPlansIndex({
    filters,
    years,
    seesEvery,
    isManager,
    summary,
    staff,
    plans,
}: Props) {
    const { apply, busy } = useFilters(routes.index.url(), filters);
    const columns = columnsFor({ staff, isManager, plans });
    const months = new Map<string, ActionPlan[]>();

    for (const plan of plans) {
        const month = plan.start_date.slice(0, 7);
        months.set(month, [...(months.get(month) ?? []), plan]);
    }

    return (
        <div className="space-y-6">
            <Head title={t('nav.action_plans')} />
            <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="max-w-prose text-sm text-muted-foreground">
                    {t(
                        seesEvery
                            ? 'action_plans.intro_all'
                            : 'action_plans.intro_own',
                    )}
                </p>
                {isManager && (
                    <div className="flex flex-wrap gap-2">
                        <PdfButton
                            label={t('action_plans.pdf.download')}
                            fileName={t('action_plans.pdf.title', {
                                year: filters.year,
                            })}
                            url={routes.report.url({
                                query: { year: filters.year },
                            })}
                            load={async () =>
                                (await import('@/lib/action-plan-pdf'))
                                    .actionPlanPdf
                            }
                        />
                        <FormDialog
                            label={t('action_plans.add')}
                            description={t('staff.required_hint')}
                            icon={<Plus aria-hidden="true" />}
                            form={routes.store.form()}
                            noValidate
                        >
                            {(errors) => (
                                <PlanFields staff={staff} errors={errors} />
                            )}
                        </FormDialog>
                    </div>
                )}
            </div>
            {summary && summary.total > 0 && <PlanOverview summary={summary} />}
            <FilterBar>
                <SelectFilter
                    label={t('action_plans.year')}
                    value={filters.year}
                    allLabel={null}
                    options={years.map((year) => ({
                        value: String(year),
                        label: String(year),
                    }))}
                    onChange={(year) => apply({ year })}
                />
                <SelectFilter
                    label={t('common.status')}
                    value={filters.status}
                    options={planStatuses.map((status) => ({
                        value: status,
                        label: t(`action_plans.status.${status}`),
                    }))}
                    onChange={(status) => apply({ status })}
                />
                <SelectFilter
                    label={t('action_plans.show_label')}
                    value={filters.show}
                    options={(isManager ? ['waiting', 'tasks'] : ['tasks']).map(
                        (show) => ({
                            value: show,
                            label: t(`action_plans.show.${show}`),
                        }),
                    )}
                    onChange={(show) => apply({ show })}
                />
                <SearchFilter
                    // A notification opens the page with a search of its own.
                    label={t('action_plans.search')}
                    value={filters.search}
                    onChange={(search) => apply({ search }, 350)}
                />
            </FilterBar>
            {plans.length === 0 && (
                <EmptyState
                    title={t(
                        seesEvery
                            ? 'action_plans.empty'
                            : 'action_plans.empty_own',
                    )}
                />
            )}
            {[...months].map(([month, group]) => (
                <Section
                    key={month}
                    title={[
                        formatMonth(month),
                        ...new Set(
                            group.map(({ session }) => session).filter(Boolean),
                        ),
                    ].join(', ')}
                >
                    <DataTable
                        caption={formatMonth(month)}
                        columns={columns}
                        rows={group}
                        busy={busy}
                    />
                </Section>
            ))}
        </div>
    );
}

ActionPlansIndex.layout = { title: t('nav.action_plans') };
