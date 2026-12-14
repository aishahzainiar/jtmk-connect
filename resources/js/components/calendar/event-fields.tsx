import { ChoiceField } from '@/components/choice-field';
import type { FormErrors } from '@/components/form-dialog';
import { TextAreaField } from '@/components/text-area-field';
import { TextField } from '@/components/text-field';
import { t } from '@/lib/i18n';

export type EventOptions = { types: string[]; visibilities: string[] };

export type EventDetails = {
    title: string;
    type: string;
    start_date: string;
    end_date: string;
    time: string | null;
    end_time: string | null;
    location: string | null;
    description: string | null;
    visibility: string;
};

export function EventFields({
    options,
    errors,
    day,
    event,
}: {
    options: EventOptions;
    errors: FormErrors;
    /** The first date of a new event. */
    day?: string;
    event?: EventDetails;
}) {
    return (
        <>
            <TextField
                name="title"
                label={t('calendar.title')}
                errors={errors}
                required
                defaultValue={event?.title}
            />
            <ChoiceField
                name="type"
                label={t('calendar.type_label')}
                values={options.types}
                labels="calendar.type"
                selected={event?.type}
                errors={errors}
            />
            <TextField
                name="start_date"
                type="date"
                label={t('calendar.start_date')}
                errors={errors}
                required
                defaultValue={event?.start_date ?? day}
            />
            <TextField
                name="end_date"
                type="date"
                label={t('calendar.end_date')}
                hint={t('calendar.end_date_hint')}
                errors={errors}
                defaultValue={event?.end_date}
            />
            <TextField
                name="start_time"
                type="time"
                label={t('calendar.start_time')}
                hint={t('calendar.time_hint')}
                errors={errors}
                defaultValue={event?.time ?? undefined}
            />
            <TextField
                name="end_time"
                type="time"
                label={t('calendar.end_time')}
                errors={errors}
                defaultValue={event?.end_time ?? undefined}
            />
            <TextField
                name="location"
                label={t('calendar.location')}
                errors={errors}
                defaultValue={event?.location ?? undefined}
            />
            <ChoiceField
                name="visibility"
                label={t('calendar.visibility')}
                values={options.visibilities}
                labels="visibility"
                selected={event?.visibility}
                errors={errors}
            />
            <TextAreaField
                name="description"
                label={t('calendar.description')}
                maxLength={2000}
                defaultValue={event?.description ?? undefined}
                errors={errors}
            />
        </>
    );
}
