import {
    averageAway,
    awayOf,
    busiestDay,
    percent,
    reasonsOf,
    type Monthly,
    type StaffFigures,
} from '@/lib/attendance-figures';
import {
    formatDate,
    formatDay,
    formatMonth,
    formatRange,
    formatTimes,
    weekdays,
} from '@/lib/dates';
import { t } from '@/lib/i18n';
import {
    BRAND,
    GREY,
    hex,
    LINE,
    MARGIN,
    Sheet,
    TRACK,
    WIDTH,
    type ReportSource,
} from '@/lib/pdf-sheet';
import type { AttendanceRecord } from '@/types';

export type AttendanceReportData = ReportSource & {
    month: string;
    figures: Monthly;
    /** Everybody who was away. */
    staff: StaffFigures[];
    /** Verified records of the month, up to today. */
    records: AttendanceRecord[];
};

/** The same colours as the graphs on the page. */
const LEAVE = hex('#2563eb');
const MOVEMENT = hex('#0d9488');

function drawTiles(sheet: Sheet, { month, figures }: AttendanceReportData) {
    const { daily, trend } = figures;
    const current = trend.find((row) => row.month === month)!;
    const busiest = busiestDay(daily);
    const most = awayOf(busiest);

    sheet.tiles([
        {
            label: t('attendance.rate'),
            value: `${percent(current.present, current)}%`,
            colour: BRAND,
        },
        {
            label: t('reports.working_days'),
            value: daily.length,
            colour: BRAND,
        },
        {
            label: `${t('dashboard.series.leave')} (${t('attendance.staff_days')})`,
            value: current.leave,
            colour: LEAVE,
        },
        {
            label: `${t('dashboard.series.movement')} (${t('attendance.staff_days')})`,
            value: current.movement,
            colour: MOVEMENT,
        },
        {
            label: t('attendance.average_away'),
            value: averageAway(current, daily.length),
            colour: BRAND,
        },
        {
            label:
                most === 0
                    ? t('attendance.busiest')
                    : `${t('attendance.busiest')}, ${formatDate(busiest.date).slice(0, 5)}`,
            value: most === 0 ? '-' : most,
            colour: BRAND,
        },
    ]);
    sheet.text(t('attendance.figures_note'), MARGIN, sheet.y + 8, 8, {
        colour: GREY,
    });
    sheet.y -= 16;
}

/** One column for each working day, divided into leave and movement. */
function drawDays(sheet: Sheet, { month, figures }: AttendanceReportData) {
    const { daily } = figures;
    sheet.text(
        t('attendance.trend_title', { month: formatMonth(month) }),
        MARGIN,
        sheet.y,
        11,
        { bold: true },
    );
    sheet.legend(
        [
            { label: t('dashboard.series.leave'), colour: LEAVE },
            { label: t('dashboard.series.movement'), colour: MOVEMENT },
        ],
        MARGIN,
        sheet.y - 18,
    );

    const height = 90;
    const base = sheet.y - 40 - height;
    const highest = Math.max(1, ...daily.map(awayOf));
    const step = WIDTH / daily.length;
    const width = Math.min(22, step - 6);

    daily.forEach((day, index) => {
        const x = MARGIN + index * step + (step - width) / 2;
        const leave = (day.leave / highest) * height;
        const movement = (day.movement / highest) * height;

        if (leave > 0) {
            sheet.box(x, base, width, leave, LEAVE);
        }

        if (movement > 0) {
            // A small gap keeps the two colours apart.
            const gap = leave > 0 ? 1 : 0;
            sheet.box(
                x,
                base + leave + gap,
                width,
                Math.max(1, movement - gap),
                MOVEMENT,
            );
        }

        sheet.centred(
            String(awayOf(day)),
            x,
            width,
            base + leave + movement + 4,
            8,
            { bold: true },
        );
        sheet.centred(formatDay(day.date), x, width, base - 11, 8, {
            colour: GREY,
        });
    });
    sheet.box(MARGIN, base - 0.5, WIDTH, 0.5, LINE);
    sheet.y = base - 36;
}

/** A name, a bar and its number on each line. The lines come closer when there are many. */
function drawBars(
    sheet: Sheet,
    title: string,
    items: { name: string; value: number; text: string }[],
    x: number,
    width: number,
) {
    sheet.text(title, x, sheet.y, 11, { bold: true });
    const step = Math.min(20, (sheet.y - 50) / Math.max(1, items.length));
    const height = Math.min(9, step - 2);
    const names = 150;
    const room = width - names - 90;
    const highest = Math.max(1, ...items.map(({ value }) => value));
    let y = sheet.y - 20;

    for (const { name, value, text } of items) {
        // A long name is written smaller, so that it stays beside its bar.
        const size = Math.min(
            8,
            step - 1,
            (8 * (names - 8)) / sheet.widthOf(name, 8),
        );
        sheet.text(name, x, y + 1, size);
        sheet.box(x + names, y, room, height, TRACK);

        if (value > 0) {
            sheet.box(x + names, y, (value / highest) * room, height, BRAND);
        }

        sheet.text(text, x + names + room + 6, y + 1, Math.min(8, step - 1), {
            bold: true,
        });
        y -= step;
    }

    if (items.length === 0) {
        sheet.text(t('attendance.nobody_away'), x, y, 9, { colour: GREY });
    }
}

function drawStaff(sheet: Sheet, staff: StaffFigures[]) {
    if (staff.length === 0) {
        return;
    }

    sheet.table(
        t('attendance.by_staff'),
        [
            { title: t('pdf.number'), width: 28 },
            { title: t('attendance.staff'), width: 250 },
            { title: t('dashboard.series.leave'), width: 60, centred: true },
            {
                title: t('dashboard.series.movement'),
                width: 60,
                centred: true,
            },
            { title: t('attendance.total'), width: 60, centred: true },
            { title: t('attendance.reasons'), width: 320 },
        ],
        staff.map((row, index) => [
            String(index + 1),
            row.name,
            String(row.leave),
            String(row.movement),
            String(awayOf(row)),
            reasonsOf(row),
        ]),
    );
}

function drawRecords(sheet: Sheet, records: AttendanceRecord[]) {
    if (records.length === 0) {
        return;
    }

    sheet.table(
        t('attendance.pdf.records'),
        [
            { title: t('pdf.number'), width: 28 },
            { title: t('attendance.staff'), width: 210 },
            { title: t('common.category'), width: 130 },
            { title: t('attendance.period'), width: 120 },
            { title: t('attendance.time'), width: 80 },
            { title: t('attendance.details'), width: 210 },
        ],
        records.map((record, index) => [
            String(index + 1),
            record.staff_name,
            record.category.name,
            formatRange(record.start_date, record.end_date),
            formatTimes(record.start_time, record.end_time),
            record.details ?? '',
        ]),
    );
}

/** The two smaller graphs of the page, as numbers. */
function drawComparisons(sheet: Sheet, figures: Monthly) {
    const columns = (first: string) => [
        { title: first, width: 178 },
        ...['rate', 'leave', 'movement', 'total'].map((key) => ({
            title: t(
                key === 'leave' || key === 'movement'
                    ? `dashboard.series.${key}`
                    : `attendance.${key}`,
            ),
            width: 150,
            centred: true,
        })),
    ];
    const cells = (count: Monthly['units'][number]) => [
        count.name,
        `${percent(count.present, count)}%`,
        String(count.leave),
        String(count.movement),
        // Averages have one decimal, and 0.1 + 0.2 must not show more.
        String(Math.round(awayOf(count) * 10) / 10),
    ];

    sheet.table(
        t('attendance.by_weekday'),
        columns(t('attendance.weekday')),
        figures.weekdays.map((row) =>
            cells({ ...row, name: weekdays[row.weekday - 1] }),
        ),
    );

    if (figures.trend.length > 1) {
        sheet.table(
            t('attendance.by_month'),
            columns(t('common.month')),
            figures.trend.map((row) =>
                cells({ ...row, name: formatMonth(row.month) }),
            ),
        );
    }
}

/** The report of one month: a page of graphs, and then the people, their records and the comparisons. */
export async function attendancePdf(
    report: AttendanceReportData,
): Promise<Uint8Array> {
    const { month, figures, staff, records } = report;
    const sheet = await Sheet.create(
        t('attendance.pdf.title', { month: formatMonth(month) }),
        report,
    );
    const half = (WIDTH - 30) / 2;

    drawTiles(sheet, report);
    drawDays(sheet, report);
    drawBars(
        sheet,
        t('attendance.by_category'),
        figures.categories.map(({ name, days, people }) => ({
            name,
            value: days,
            text: `${t('common.days', { count: days })}, ${t('attendance.people', { count: people })}`,
        })),
        MARGIN,
        half,
    );
    drawBars(
        sheet,
        t('attendance.by_unit'),
        figures.units.map((unit) => {
            const rate = percent(awayOf(unit), unit);

            return { name: unit.name, value: rate, text: `${rate}%` };
        }),
        MARGIN + half + 30,
        half,
    );

    sheet.add();
    drawStaff(sheet, staff);
    drawRecords(sheet, records);
    drawComparisons(sheet, figures);

    return sheet.save();
}
