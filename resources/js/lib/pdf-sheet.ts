import {
    PDFDocument,
    rgb,
    StandardFonts,
    type PDFFont,
    type PDFPage,
    type RGB,
} from 'pdf-lib';
import { formatDateTime } from '@/lib/dates';
import { t } from '@/lib/i18n';
import { plain, wrap } from '@/lib/pdf-text';

/** A4 on its side */
const PAGE: [number, number] = [842, 595];
const BOTTOM = 40;
export const MARGIN = 32;
export const WIDTH = PAGE[0] - MARGIN * 2;

export const hex = (colour: string): RGB =>
    rgb(
        parseInt(colour.slice(1, 3), 16) / 255,
        parseInt(colour.slice(3, 5), 16) / 255,
        parseInt(colour.slice(5, 7), 16) / 255,
    );

export const INK = hex('#1c1533');
export const GREY = hex('#5b5670');
export const LINE = hex('#c9c5d6');
export const BRAND = hex('#5b21b6');
export const WHITE = hex('#ffffff');
/** Behind a bar that shows a share. */
export const TRACK = hex('#dedaea');
const PALE = hex('#f1eff7');

/** A table cell with a colour of its own. The text always says the same as the colour. */
export type Mark = { text: string; colour: RGB };

export type TableColumn = { title: string; width: number; centred?: boolean };

/** What every report tells about itself. */
export type ReportSource = {
    department: string;
    made_by: string;
    made_at: string;
};

type TextOptions = { bold?: boolean; colour?: RGB };

/** A report: the page that is drawn on, and the place where the next thing goes. */
export class Sheet {
    page!: PDFPage;

    y = 0;

    private constructor(
        private readonly pdf: PDFDocument,
        private readonly fonts: { regular: PDFFont; bold: PDFFont },
        private readonly title: string,
        private readonly source: ReportSource,
    ) {
        this.add();
        this.box(0, PAGE[1] - 76, PAGE[0], 76, BRAND);
        this.text(source.department, MARGIN, PAGE[1] - 32, 11, {
            colour: WHITE,
        });
        this.text(title, MARGIN, PAGE[1] - 57, 20, {
            bold: true,
            colour: WHITE,
        });
        this.y = PAGE[1] - 96;
    }

    static async create(title: string, source: ReportSource) {
        const pdf = await PDFDocument.create();
        pdf.setTitle(title);

        return new Sheet(
            pdf,
            {
                regular: await pdf.embedFont(StandardFonts.Helvetica),
                bold: await pdf.embedFont(StandardFonts.HelveticaBold),
            },
            title,
            source,
        );
    }

    add() {
        this.page = this.pdf.addPage(PAGE);
        this.y = PAGE[1] - MARGIN;
    }

    widthOf(content: string, size: number, bold = false) {
        return this.font(bold).widthOfTextAtSize(plain(content), size);
    }

    text(
        content: string,
        x: number,
        y: number,
        size: number,
        { bold = false, colour = INK }: TextOptions = {},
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
        options: TextOptions = {},
    ) {
        const length = this.widthOf(content, size, options.bold);
        this.text(content, x + (width - length) / 2, y, size, options);
    }

    box(x: number, y: number, width: number, height: number, colour: RGB) {
        this.page.drawRectangle({ x, y, width, height, color: colour });
    }

    /** Large numbers beside each other. */
    tiles(tiles: { label: string; value: string | number; colour: RGB }[]) {
        const gap = 10;
        const width = (WIDTH - gap * (tiles.length - 1)) / tiles.length;
        const height = 54;

        tiles.forEach(({ label, value, colour }, index) => {
            const x = MARGIN + index * (width + gap);
            const y = this.y - height;
            this.box(x, y, width, height, PALE);
            this.box(x, y, 4, height, colour);
            this.text(String(value), x + 14, y + 25, 22, { bold: true });
            this.text(label, x + 14, y + 10, 8.5, { colour: GREY });
        });
        this.y -= height + 24;
    }

    legend(items: { label: string; colour: RGB }[], x: number, y: number) {
        let left = x;

        for (const { label, colour } of items) {
            this.box(left, y, 8, 8, colour);
            this.text(label, left + 12, y + 1, 8, { colour: GREY });
            left += 24 + this.widthOf(label, 8);
        }
    }

    /** A table that goes on over as many pages as it needs. */
    table(title: string, columns: TableColumn[], rows: (string | Mark)[][]) {
        const header = () =>
            this.row(
                columns,
                columns.map((column) => column.title),
                true,
            );

        // A heading is never left alone at the bottom.
        if (this.y - 60 - this.heightOf(columns, rows[0] ?? []) < BOTTOM) {
            this.add();
        }

        this.text(title, MARGIN, this.y - 12, 11, {
            bold: true,
            colour: BRAND,
        });
        this.y -= 20;
        header();

        for (const row of rows) {
            if (this.y - this.heightOf(columns, row) < BOTTOM) {
                this.add();
                header();
            }

            this.row(columns, row);
        }

        this.y -= 18;
    }

    /** Puts the same line at the bottom of every page. */
    async save(): Promise<Uint8Array> {
        const { made_at, made_by } = this.source;
        const made = t('pdf.made', {
            date: formatDateTime(made_at),
            name: made_by,
        });
        const pages = this.pdf.getPages();

        pages.forEach((page, index) => {
            this.page = page;
            this.text(
                [
                    this.title,
                    made,
                    t('pdf.page', { number: index + 1, total: pages.length }),
                ].join(' | '),
                MARGIN,
                20,
                7.5,
                { colour: GREY },
            );
        });

        return this.pdf.save();
    }

    private font(bold: boolean) {
        return bold ? this.fonts.bold : this.fonts.regular;
    }

    private linesOf(
        columns: TableColumn[],
        cells: (string | Mark)[],
        isHeader = false,
    ) {
        return cells.map((cell, index) =>
            wrap(
                typeof cell === 'string' ? cell : cell.text,
                this.font(isHeader),
                isHeader ? 7 : 7.5,
                columns[index].width - 8,
            ),
        );
    }

    private heightOf(
        columns: TableColumn[],
        cells: (string | Mark)[],
        isHeader = false,
    ) {
        const lines = this.linesOf(columns, cells, isHeader);

        return (
            Math.max(1, ...lines.map(({ length }) => length)) *
                (isHeader ? 9 : 9.5) +
            7
        );
    }

    private row(
        columns: TableColumn[],
        cells: (string | Mark)[],
        isHeader = false,
    ) {
        const size = isHeader ? 7 : 7.5;
        const lines = this.linesOf(columns, cells, isHeader);
        const height = this.heightOf(columns, cells, isHeader);
        const options = { bold: isHeader, colour: isHeader ? WHITE : INK };
        let x = MARGIN;

        cells.forEach((cell, index) => {
            const { width, centred } = columns[index];
            this.page.drawRectangle({
                x,
                y: this.y - height,
                width,
                height,
                color: isHeader
                    ? BRAND
                    : typeof cell === 'string'
                      ? WHITE
                      : cell.colour,
                borderColor: LINE,
                borderWidth: 0.5,
            });
            lines[index].forEach((line, position) => {
                const y = this.y - 1 - (size + 2) * (position + 1);

                if (centred) {
                    this.centred(line, x, width, y, size, options);
                } else {
                    this.text(line, x + 4, y, size, options);
                }
            });
            x += width;
        });
        this.y -= height;
    }
}
