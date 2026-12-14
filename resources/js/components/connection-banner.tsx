import { WifiOff } from 'lucide-react';
import { useOnline } from '@/hooks/use-online';
import { t } from '@/lib/i18n';

export function ConnectionBanner() {
    const online = useOnline();

    return (
        <div role="status" aria-live="polite">
            {!online && (
                <p className="flex items-center gap-2 border-b border-warning/50 bg-warning-soft px-4 py-2.5 text-sm text-warning">
                    <WifiOff className="size-4 shrink-0" aria-hidden="true" />
                    {t('connection.banner')}
                </p>
            )}
        </div>
    );
}
