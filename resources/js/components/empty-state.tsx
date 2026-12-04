import { Inbox } from 'lucide-react';
import { t } from '@/lib/i18n';

export function EmptyState({
    title = t('common.empty'),
    hint = t('common.empty_hint'),
}: {
    title?: string;
    hint?: string;
}) {
    return (
        <div className="flex flex-col items-center gap-1 rounded-lg border border-dashed bg-card px-6 py-12 text-center">
            <Inbox
                className="mb-2 size-8 text-muted-foreground"
                aria-hidden="true"
            />
            <p className="font-medium">{title}</p>
            <p className="text-sm text-muted-foreground">{hint}</p>
        </div>
    );
}
