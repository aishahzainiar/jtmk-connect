import {
    degrees,
    PDFDocument,
    rgb,
    StandardFonts,
    type PDFFont,
    type PDFImage,
    type PDFPage,
} from 'pdf-lib';

export type Stamp = {
    name: string;
    position: string;
    department: string;
    /** Below the name, for example "Ditandatangani secara digital pada 14/12/2026". */
    line: string;
};

const WIDTH = 190;
const MARGIN = 32;
const INK = rgb(0.1, 0.1, 0.15);

/** The fonts of every PDF reader have Latin letters only. */
const plain = (text: string) =>
    text.normalize('NFKD').replace(/[^\x20-\x7E]/g, '');

/**
 * Draws as the reader sees the page: from the bottom left corner, also when the
 * page is stored on its side, as many scanners do.
 */
function viewOf(page: PDFPage) {
    const { x, y, width, height } = page.getCropBox();
    const angle = ((page.getRotation().angle % 360) + 360) % 360;
    const isSideways = angle === 90 || angle === 270;
    const place = (right: number, up: number): [number, number] => {
        switch (angle) {
            case 90:
                return [width - up, right];
            case 180:
                return [width - right, height - up];
            case 270:
                return [up, height - right];
            default:
                return [right, up];
        }
    };

    return {
        width: isSideways ? height : width,
        height: isSideways ? width : height,
        at: (right: number, up: number) => {
            const [left, bottom] = place(right, up);

            return { x: x + left, y: y + bottom };
        },
        rotate: degrees(angle),
    };
}

/** Puts the signature in the bottom right corner of a page. */
function stampPage(
    page: PDFPage,
    image: PDFImage,
    { regular, bold }: { regular: PDFFont; bold: PDFFont },
    stamp: Stamp,
) {
    const view = viewOf(page);
    // Scanned pages can be much larger than A4, and the signature grows with them.
    const scale = Math.min(view.width, view.height) / 595;
    const left = view.width - (WIDTH + MARGIN) * scale;
    let up = MARGIN * scale;

    const write = (text: string, font: PDFFont, size: number) => {
        const content = plain(text);
        const full = font.widthOfTextAtSize(content, size * scale);
        // A long name becomes smaller instead of running off the page.
        const fitted =
            size * scale * Math.min(1, (WIDTH * scale) / Math.max(1, full));

        page.drawText(content, {
            ...view.at(left, up),
            size: fitted,
            font,
            color: INK,
            rotate: view.rotate,
        });
        up += (size + 3) * scale;
    };

    // From the bottom up.
    write(stamp.line, regular, 7);
    write(stamp.department, regular, 8);
    write(stamp.position, regular, 8);
    write(stamp.name, bold, 9);

    page.drawLine({
        start: view.at(left, up),
        end: view.at(left + WIDTH * scale, up),
        thickness: 0.75 * scale,
        color: INK,
    });

    const size = image.scaleToFit(150 * scale, 48 * scale);
    page.drawImage(image, {
        ...view.at(left + 6 * scale, up + 2 * scale),
        ...size,
        rotate: view.rotate,
    });
}

/** Signs every page, so a printed page is never without a signature. */
export async function signPdf(
    file: ArrayBuffer,
    /** PNG with a transparent background */
    signature: ArrayBuffer,
    stamp: Stamp,
): Promise<Uint8Array> {
    const pdf = await PDFDocument.load(file);
    const image = await pdf.embedPng(signature);
    const regular = await pdf.embedFont(StandardFonts.Helvetica);
    const bold = await pdf.embedFont(StandardFonts.HelveticaBold);

    for (const page of pdf.getPages()) {
        stampPage(page, image, { regular, bold }, stamp);
    }

    return pdf.save();
}
