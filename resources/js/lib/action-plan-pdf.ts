import { formatDate, formatMonth, formatRange } from '@/lib/dates';
import { t } from '@/lib/i18n';
import {
    BRAND,
    GREY,
    hex,
    MARGIN,
    Sheet,
    TRACK,
    WHITE,
    WIDTH,
    type Mark,
    type TableColumn,
} from '@/lib/pdf-sheet';
import {
    planStatuses,
    type ActionPlan,
    type PlanDocument,
    type PlanReport,
    type PlanStatus,
} from '@/types/action-plans';

/** Each colour always stands beside its name or number. */
const statusColours: Record<PlanStatus, ReturnType<typeof hex>> = {
    planned: hex('#6d5bd0'),
    done: hex('#0f8a5f'),
    postponed: hex('#d97706'),
    cancelled: hex('#be123c'),
};

const marks = {
    yes: hex('#bbf7d0'),
    waiting: hex('#fde68a'),
    no: hex('#fecdd3'),
    none: hex('#e5e7eb'),
};

function drawTiles(sheet: Sheet, { summary }: PlanReport) {
    sheet.tiles([
        {
            label: t('action_plans.total'),
            value: summary.total,
            colour: BRAND,
        },
        ...planStatuses.map((status) => ({
            label: t(`action_plans.status.${status}`),
            value: summary.statuses[status],
            colour: statusColours[status],
        })),
    ]);
}

/** The number of programs in each month, divided by how they went. */
function drawMonths(
    sheet: Sheet,
    { year, summary }: PlanReport,
    x: number,
    width: number,
) {
    let y = sheet.y;
    sheet.text(t('action_plans.pdf.by_month'), x, y, 11, { bold: true });
    y -= 18;

    sheet.legend(
        planStatuses.map((status) => ({
            label: t(`action_plans.status.${status}`),
            colour: statusColours[status],
        })),
        x,
        y,
    );

    const months = Array.from({ length: 12 }, (_, index) => {
        const month = `${year}-${String(index + 1).padStart(2, '0')}`;
        const counts = summary.months.find(
            (item) => item.month === month,
        )?.statuses;

        return {
            month,
            counts,
            total: planStatuses.reduce(
                (sum, status) => sum + (counts?.[status] ?? 0),
                0,
            ),
        };
    });
    const highest = Math.max(1, ...months.map(({ total }) => total));
    const names = 72;
    const unit = (width - names - 24) / highest;
    y -= 22;

    for (const { month, counts, total } of months) {
        sheet.text(formatMonth(month).replace(` ${year}`, ''), x, y + 3, 9);
        let start = x + names;

        for (const status of planStatuses) {
            const count = counts?.[status] ?? 0;

            if (count > 0) {
                // A small gap keeps neighbouring colours apart.
                sheet.box(
                    start,
                    y,
                    count * unit - 1.5,
                    13,
                    statusColours[status],
                );

                if (count * unit > 12) {
                    sheet.centred(
                        String(count),
                        start,
                        count * unit - 1.5,
                        y + 3.5,
                        8,
                        { bold: true, colour: WHITE },
                    );
                }

                start += count * unit;
            }
        }

        sheet.text(String(total), start + 5, y + 3, 9, { bold: true });
        y -= 24;
    }
}

/** How many of the documents that are needed have arrived. */
function drawDocuments(
    sheet: Sheet,
    { summary }: PlanReport,
    x: number,
    width: number,
) {
    let y = sheet.y;
    sheet.text(t('action_plans.completeness'), x, y, 11, { bold: true });
    y -= 30;

    const rows = summary.documents.flatMap(
        ({ kind, needed, verified, hardcopy }) => [
            { text: `action_plans.progress.${kind}`, value: verified, needed },
            {
                text: `action_plans.progress.${kind}_hardcopy`,
                value: hardcopy,
                needed,
            },
        ],
    );

    for (const { text, value, needed } of rows) {
        const share = needed === 0 ? 0 : value / needed;
        const figure = `${value} / ${needed} (${Math.round(share * 100)}%)`;
        sheet.text(t(text), x, y, 9);
        sheet.text(figure, x + width - sheet.widthOf(figure, 9, true), y, 9, {
            bold: true,
        });
        sheet.box(x, y - 14, width, 8, TRACK);

        if (share > 0) {
            sheet.box(x, y - 14, width * share, 8, BRAND);
        }

        y -= 40;
    }

    for (const { kind, submitted } of summary.documents) {
        sheet.text(
            t(`action_plans.pdf.waiting_${kind}`, { count: submitted }),
            x,
            y,
            9,
            { colour: GREY },
        );
        y -= 16;
    }
}

function softcopy({ is_needed, file }: PlanDocument): Mark {
    if (file) {
        return {
            verified: { text: t('common.yes'), colour: marks.yes },
            submitted: {
                text: t('action_plans.pdf.checking'),
                colour: marks.waiting,
            },
            returned: { text: t('action_plans.pdf.fix'), colour: marks.no },
        }[file.status];
    }

    return is_needed
        ? { text: t('common.no'), colour: marks.no }
        : { text: '-', colour: marks.none };
}

function hardcopy({ is_needed, has_hardcopy }: PlanDocument): Mark {
    if (has_hardcopy) {
        return { text: t('common.yes'), colour: marks.yes };
    }

    return is_needed
        ? { text: t('common.no'), colour: marks.no }
        : { text: '-', colour: marks.none };
}

type Column = TableColumn & {
    cell: (plan: ActionPlan, number: number) => string | Mark;
};

const columns = (): Column[] => {
    const document = (
        kind: PlanDocument['kind'],
        mark: (document: PlanDocument) => Mark,
        title: string,
    ): Column => ({
        title: t(title),
        width: 44,
        centred: true,
        cell: ({ documents }) =>
            mark(documents.find((item) => item.kind === kind)!),
    });

    return [
        {
            title: t('pdf.number'),
            width: 24,
            cell: (_, number) => String(number),
        },
        {
            title: t('action_plans.title'),
            width: 178,
            cell: ({ title }) => title,
        },
        {
            title: t('action_plans.date'),
            width: 62,
            cell: ({ start_date, end_date }) =>
                formatRange(start_date, end_date),
        },
        {
            title: t('action_plans.committee'),
            width: 92,
            cell: ({ committee, staff }) =>
                committee ?? staff.map(({ name }) => name).join(', '),
        },
        {
            title: t('action_plans.kpi'),
            width: 62,
            cell: ({ kpi }) => kpi ?? '',
        },
        {
            title: t('action_plans.budget'),
            width: 56,
            cell: ({ budget }) => budget ?? '',
        },
        {
            title: t('action_plans.pdf.progress'),
            width: 128,
            cell: ({ status, postponed_to, note }) =>
                [
                    t(`action_plans.status.${status}`),
                    postponed_to &&
                        t('action_plans.new_date', {
                            date: formatDate(postponed_to),
                        }),
                    note,
                ]
                    .filter(Boolean)
                    .join('. '),
        },
        document('proposal', softcopy, 'action_plans.pdf.proposal_soft'),
        document('report', softcopy, 'action_plans.pdf.report_soft'),
        document('proposal', hardcopy, 'action_plans.pdf.proposal_hard'),
        document('report', hardcopy, 'action_plans.pdf.report_hard'),
    ];
};

function drawTable(sheet: Sheet, { plans }: PlanReport) {
    const table = columns();
    const months = new Map<string, ActionPlan[]>();

    for (const plan of plans) {
        const month = plan.start_date.slice(0, 7);
        months.set(month, [...(months.get(month) ?? []), plan]);
    }

    for (const [month, group] of months) {
        const sessions = [
            ...new Set(group.map(({ session }) => session).filter(Boolean)),
        ];
        sheet.table(
            [formatMonth(month), ...sessions].join(' | '),
            table,
            group.map((plan, index) =>
                table.map(({ cell }) => cell(plan, index + 1)),
            ),
        );
    }
}

/** The full report of a year: one page of figures, and then every program by month. */
export async function actionPlanPdf(report: PlanReport): Promise<Uint8Array> {
    const sheet = await Sheet.create(
        t('action_plans.pdf.title', { year: report.year }),
        report,
    );
    drawTiles(sheet, report);
    const half = (WIDTH - 40) / 2;
    drawMonths(sheet, report, MARGIN, half + 30);
    drawDocuments(sheet, report, MARGIN + half + 70, half - 30);

    if (report.plans.length > 0) {
        sheet.add();
        drawTable(sheet, report);
    }

    return sheet.save();
}
