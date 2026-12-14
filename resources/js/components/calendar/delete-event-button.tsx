import { Trash2 } from 'lucide-react';
import { ConfirmButton } from '@/components/confirm-button';
import { t } from '@/lib/i18n';
import { destroy } from '@/routes/calendar';

export function DeleteEventButton({
    event,
}: {
    event: { id: number; title: string };
}) {
    return (
        <ConfirmButton
            label={t('calendar.delete')}
            title={t('calendar.delete_title', { title: event.title })}
            description={t('calendar.delete_description')}
            form={destroy.form(event.id)}
            variant="destructive"
            icon={<Trash2 aria-hidden="true" />}
        />
    );
}
