import { CalendarPlus } from 'lucide-react';
import {
    EventFields,
    type EventOptions,
} from '@/components/calendar/event-fields';
import { FormDialog } from '@/components/form-dialog';
import { t } from '@/lib/i18n';
import { store } from '@/routes/calendar';

type Props = { options: EventOptions; day: string };

export function AddEventDialog({ options, day }: Props) {
    return (
        <FormDialog
            label={t('calendar.add')}
            icon={<CalendarPlus aria-hidden="true" />}
            description={t('staff.required_hint')}
            form={store.form()}
            noValidate
        >
            {(errors) => (
                <EventFields options={options} errors={errors} day={day} />
            )}
        </FormDialog>
    );
}
