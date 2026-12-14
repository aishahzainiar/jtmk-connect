import { FileDown } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';

/** Downloads a report. The server sends the data, and the browser makes the PDF. */
export function PdfButton<Data>({
    label,
    fileName,
    url,
    load,
}: {
    label: string;
    /** Without ".pdf". */
    fileName: string;
    url: string;
    /** Loads the code that draws this report. The PDF library is large, so it waits for a click. */
    load: () => Promise<(data: Data) => Promise<Uint8Array>>;
}) {
    const [busy, setBusy] = useState(false);

    const download = async () => {
        setBusy(true);

        try {
            const [draw, response] = await Promise.all([
                load(),
                fetch(url, { headers: { Accept: 'application/json' } }),
            ]);

            if (!response.ok) {
                throw new Error(`The report answered ${response.status}.`);
            }

            const pdf = await draw((await response.json()) as Data);
            const file = URL.createObjectURL(
                new Blob([new Uint8Array(pdf)], { type: 'application/pdf' }),
            );
            const link = document.createElement('a');
            link.href = file;
            link.download = `${fileName}.pdf`;
            link.click();
            // The browser reads the file after the click.
            setTimeout(() => URL.revokeObjectURL(file), 60_000);
        } catch {
            toast.error(t('pdf.failed'));
        } finally {
            setBusy(false);
        }
    };

    return (
        <Button
            type="button"
            variant="outline"
            disabled={busy}
            onClick={() => void download()}
        >
            {busy ? <Spinner /> : <FileDown aria-hidden="true" />}
            {label}
        </Button>
    );
}
