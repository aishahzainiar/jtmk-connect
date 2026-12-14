import { FileDown } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { report } from '@/routes/action-plans';
import type { PlanReport } from '@/types/action-plans';

/** Downloads the full report of a year. The browser makes the PDF. */
export function ReportButton({ year }: { year: string }) {
    const [busy, setBusy] = useState(false);

    const download = async () => {
        setBusy(true);

        try {
            const [{ actionPlanPdf }, response] = await Promise.all([
                // The PDF library is large, so it is only loaded for a report.
                import('@/lib/action-plan-pdf'),
                fetch(report.url({ query: { year } }), {
                    headers: { Accept: 'application/json' },
                }),
            ]);

            if (!response.ok) {
                throw new Error(`The report answered ${response.status}.`);
            }

            const pdf = await actionPlanPdf(
                (await response.json()) as PlanReport,
            );
            const url = URL.createObjectURL(
                new Blob([new Uint8Array(pdf)], { type: 'application/pdf' }),
            );
            const link = document.createElement('a');
            link.href = url;
            link.download = `${t('action_plans.pdf.title', { year })}.pdf`;
            link.click();
            // The browser reads the file after the click.
            setTimeout(() => URL.revokeObjectURL(url), 60_000);
        } catch {
            toast.error(t('action_plans.pdf.failed'));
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
            {t('action_plans.pdf.download')}
        </Button>
    );
}
