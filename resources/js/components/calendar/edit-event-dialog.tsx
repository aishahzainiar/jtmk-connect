import { Pencil } from 'lucide-react';
import {
    EventFields,
    type EventDetails,
    type EventOptions,
} from '@/components/calendar/event-fields';
import { FormDialog } from '@/components/form-dialog';
import { t } from '@/lib/i18n';
import { update } from '@/routes/calendar';

type Props = { options: EventOptions; event: EventDetails & { id: number } };

export function EditEventDialog({ options, event }: Props) {
    return (
        <FormDialog
            label={t('calendar.edit')}
            title={t('calendar.edit_title', { title: event.title })}
            icon={<Pencil aria-hidden="true" />}
            description={t('staff.required_hint')}
            submitLabel={t('account.save')}
            form={update.form(event.id)}
            noValidate
        >
            {(errors) => (
                <EventFields options={options} errors={errors} event={event} />
            )}
        </FormDialog>
    );
}
