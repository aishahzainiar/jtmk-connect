import {
    PDFDocument,
    rgb,
    StandardFonts,
    type PDFFont,
    type PDFPage,
    type RGB,
} from 'pdf-lib';
import {
    formatDate,
    formatDateTime,
    formatMonth,
    formatRange,
} from '@/lib/dates';
import { t } from '@/lib/i18n';
import { plain, wrap } from '@/lib/pdf-text';
import {
    planStatuses,
    type ActionPlan,
    type PlanDocument,
    type PlanReport,
    type PlanStatus,
} from '@/types/action-plans';

/** A4 on its side */
const PAGE: [number, number] = [842, 595];
const MARGIN = 32;
const WIDTH = PAGE[0] - MARGIN * 2;
const BOTTOM = 40;

const hex = (colour: string): RGB =>
    rgb(
        parseInt(colour.slice(1, 3), 16) / 255,
        parseInt(colour.slice(3, 5), 16) / 255,
        parseInt(colour.slice(5, 7), 16) / 255,
    );

const INK = hex('#1c1533');
const GREY = hex('#5b5670');
const LINE = hex('#c9c5d6');
const PALE = hex('#f1eff7');
const BRAND = hex('#5b21b6');
const WHITE = hex('#ffffff');

/** Each colour always stands beside its name or number. */
const statusColours: Record<PlanStatus, RGB> = {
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

type Mark = { text: string; colour: RGB };
type Fonts = { regular: PDFFont; bold: PDFFont };

/** One page and the place where the next thing goes, counted from the top. */
class Sheet {
    page!: PDFPage;

    y = 0;

    constructor(
        readonly pdf: PDFDocument,
        readonly fonts: Fonts,
    ) {
        this.add();
    }

    add() {
        this.page = this.pdf.addPage(PAGE);
        this.y = PAGE[1] - MARGIN;
    }

    text(
        content: string,
        x: number,
        y: number,
        size: number,
        { bold = false, colour = INK }: { bold?: boolean; colour?: RGB } = {},
    ) {
        this.page.drawText(plain(content), {
            x,
            y,
            size,
            font: this.font(bold),
            color: colour,
        });
    }

    centred(
        content: string,
        x: number,
        width: number,
        y: number,
        size: number,
        options: { bold?: boolean; colour?: RGB } = {},
    ) {
        const length = this.font(options.bold ?? false).widthOfTextAtSize(
            plain(content),
            size,
        );
        this.text(content, x + (width - length) / 2, y, size, options);
    }

    box(x: number, y: number, width: number, height: number, colour: RGB) {
        this.page.drawRectangle({ x, y, width, height, color: colour });
    }

    font(bold: boolean) {
        return bold ? this.fonts.bold : this.fonts.regular;
    }
}

function drawTitle(sheet: Sheet, report: PlanReport) {
    sheet.box(0, PAGE[1] - 76, PAGE[0], 76, BRAND);
    sheet.text(report.department, MARGIN, PAGE[1] - 32, 11, { colour: WHITE });
    sheet.text(
        t('action_plans.pdf.title', { year: report.year }),
        MARGIN,
        PAGE[1] - 57,
        20,
        { bold: true, colour: WHITE },
    );
    sheet.y = PAGE[1] - 96;
}

function drawTiles(sheet: Sheet, { summary }: PlanReport) {
    const tiles = [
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
    ];
    const gap = 10;
    const width = (WIDTH - gap * (tiles.length - 1)) / tiles.length;
    const height = 54;

    tiles.forEach(({ label, value, colour }, index) => {
        const x = MARGIN + index * (width + gap);
        const y = sheet.y - height;
        sheet.box(x, y, width, height, PALE);
        sheet.box(x, y, 4, height, colour);
        sheet.text(String(value), x + 14, y + 25, 22, { bold: true });
        sheet.text(label, x + 14, y + 10, 9, { colour: GREY });
    });
    sheet.y -= height + 24;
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

    let left = x;
    for (const status of planStatuses) {
        const label = t(`action_plans.status.${status}`);
        sheet.box(left, y, 8, 8, statusColours[status]);
        sheet.text(label, left + 12, y + 1, 8, { colour: GREY });
        left += 24 + sheet.fonts.regular.widthOfTextAtSize(plain(label), 8);
    }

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
        sheet.text(
            figure,
            x + width - sheet.fonts.bold.widthOfTextAtSize(figure, 9),
            y,
            9,
            { bold: true },
        );
        sheet.box(x, y - 14, width, 8, hex('#dedaea'));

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

type Column = {
    title: string;
    width: number;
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
        cell: ({ documents }) =>
            mark(documents.find((item) => item.kind === kind)!),
    });

    return [
        {
            title: t('action_plans.pdf.number'),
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

function drawRow(
    sheet: Sheet,
    table: Column[],
    cells: (string | Mark)[],
    isHeader = false,
) {
    const size = isHeader ? 7 : 7.5;
    const lead = size + 2;
    const lines = cells.map((cell, index) =>
        wrap(
            typeof cell === 'string' ? cell : cell.text,
            sheet.font(isHeader),
            size,
            table[index].width - 8,
        ),
    );
    const height = Math.max(1, ...lines.map(({ length }) => length)) * lead + 7;

    let x = MARGIN;
    cells.forEach((cell, index) => {
        const { width } = table[index];
        const isMark = typeof cell !== 'string';
        sheet.page.drawRectangle({
            x,
            y: sheet.y - height,
            width,
            height,
            color: isHeader ? BRAND : isMark ? cell.colour : WHITE,
            borderColor: LINE,
            borderWidth: 0.5,
        });
        lines[index].forEach((line, position) => {
            const y = sheet.y - 3 - lead * (position + 1) + 2;
            const options = {
                bold: isHeader,
                colour: isHeader ? WHITE : INK,
            };

            if (isMark || (isHeader && index > 6)) {
                sheet.centred(line, x, width, y, size, options);
            } else {
                sheet.text(line, x + 4, y, size, options);
            }
        });
        x += width;
    });
    sheet.y -= height;
}

/** The height that drawRow will need. */
function heightOf(sheet: Sheet, table: Column[], cells: (string | Mark)[]) {
    const lines = cells.map(
        (cell, index) =>
            wrap(
                typeof cell === 'string' ? cell : cell.text,
                sheet.fonts.regular,
                7.5,
                table[index].width - 8,
            ).length,
    );

    return Math.max(1, ...lines) * 9.5 + 7;
}

function drawTable(sheet: Sheet, { plans }: PlanReport) {
    const table = columns();
    const header = () =>
        drawRow(
            sheet,
            table,
            table.map(({ title }) => title),
            true,
        );
    const months = new Map<string, ActionPlan[]>();

    for (const plan of plans) {
        const month = plan.start_date.slice(0, 7);
        months.set(month, [...(months.get(month) ?? []), plan]);
    }

    for (const [month, group] of months) {
        const sessions = [
            ...new Set(group.map(({ session }) => session).filter(Boolean)),
        ];
        const title = [formatMonth(month), ...sessions].join('  |  ');
        const rows = group.map((plan, index) =>
            table.map(({ cell }) => cell(plan, index + 1)),
        );

        // A heading is never left alone at the bottom.
        if (sheet.y - 60 - heightOf(sheet, table, rows[0]) < BOTTOM) {
            sheet.add();
        }

        sheet.text(title, MARGIN, sheet.y - 12, 11, {
            bold: true,
            colour: BRAND,
        });
        sheet.y -= 20;
        header();

        for (const row of rows) {
            if (sheet.y - heightOf(sheet, table, row) < BOTTOM) {
                sheet.add();
                header();
            }

            drawRow(sheet, table, row);
        }

        sheet.y -= 18;
    }
}

/** The full report of a year: one page of figures, and then every program by month. */
export async function actionPlanPdf(report: PlanReport): Promise<Uint8Array> {
    const pdf = await PDFDocument.create();
    const title = t('action_plans.pdf.title', { year: report.year });
    pdf.setTitle(title);
    const fonts = {
        regular: await pdf.embedFont(StandardFonts.Helvetica),
        bold: await pdf.embedFont(StandardFonts.HelveticaBold),
    };
    const sheet = new Sheet(pdf, fonts);

    drawTitle(sheet, report);
    drawTiles(sheet, report);
    const half = (WIDTH - 40) / 2;
    drawMonths(sheet, report, MARGIN, half + 30);
    drawDocuments(sheet, report, MARGIN + half + 70, half - 30);

    if (report.plans.length > 0) {
        sheet.add();
        drawTable(sheet, report);
    }

    const pages = pdf.getPages();
    pages.forEach((page, index) => {
        const text = plain(
            `${title}  |  ${t('action_plans.pdf.made', { date: formatDateTime(report.made_at), name: report.made_by })}  |  ${t('action_plans.pdf.page', { number: index + 1, total: pages.length })}`,
        );
        page.drawText(text, {
            x: MARGIN,
            y: 20,
            size: 7.5,
            font: fonts.regular,
            color: GREY,
        });
    });

    return pdf.save();
}
