import type { PDFFont } from 'pdf-lib';

/** The fonts of every PDF reader have Latin letters only. */
export const plain = (text: string) =>
    text
        .replace(/[‐-―]/g, '-')
        .replace(/[‘’]/g, "'")
        .replace(/[“”]/g, '"')
        .replace(/\s+/g, ' ')
        .normalize('NFKD')
        .replace(/[^\x20-\x7E]/g, '');

/** Breaks a text into lines that fit. A word that is too long is cut. */
export function wrap(
    text: string,
    font: PDFFont,
    size: number,
    width: number,
): string[] {
    const fits = (part: string) => font.widthOfTextAtSize(part, size) <= width;
    const lines: string[] = [];
    let line = '';

    for (const word of plain(text).split(' ')) {
        const longer = line ? `${line} ${word}` : word;

        if (fits(longer)) {
            line = longer;
            continue;
        }

        if (line) {
            lines.push(line);
        }

        line = '';

        for (const letter of word) {
            if (!fits(line + letter)) {
                lines.push(line);
                line = '';
            }

            line += letter;
        }
    }

    return line ? [...lines, line] : lines;
}
