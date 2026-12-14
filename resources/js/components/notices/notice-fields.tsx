import { CheckboxField } from '@/components/checkbox-field';
import { ChoiceField } from '@/components/choice-field';
import type { FormErrors } from '@/components/form-dialog';
import { TextAreaField } from '@/components/text-area-field';
import { TextField } from '@/components/text-field';
import { t } from '@/lib/i18n';
import type { Visibility } from '@/types';

export type NoticeOptions = {
    categories: string[];
    priorities: string[];
    /** Null for staff: their notices are always for everyone. */
    visibilities: Visibility[] | null;
};

export type NoticeDetails = {
    id: number;
    title: string;
    description: string;
    category: string;
    priority: string;
    visibility: Visibility;
    is_pinned: boolean;
    expires_at: string | null;
};

export function NoticeFields({
    options,
    errors,
    notice,
}: {
    options: NoticeOptions;
    errors: FormErrors;
    /** The notice being edited. */
    notice?: NoticeDetails;
}) {
    return (
        <>
            <div className="sm:col-span-2">
                <TextField
                    name="title"
                    label={t('notices.title')}
                    errors={errors}
                    required
                    defaultValue={notice?.title}
                />
            </div>
            <TextAreaField
                name="description"
                label={t('notices.description')}
                rows={6}
                maxLength={5000}
                required
                defaultValue={notice?.description}
                errors={errors}
            />
            <ChoiceField
                name="category"
                label={t('common.category')}
                values={options.categories}
                labels="notices.category"
                selected={notice?.category}
                errors={errors}
            />
            <ChoiceField
                name="priority"
                label={t('notices.priority_label')}
                values={options.priorities}
                labels="notices.priority"
                selected={notice?.priority ?? 'normal'}
                errors={errors}
            />
            <TextField
                name="expires_at"
                type="date"
                label={t('notices.expires_at')}
                hint={t('notices.expires_hint')}
                errors={errors}
                defaultValue={notice?.expires_at ?? undefined}
            />
            {options.visibilities && (
                <>
                    <ChoiceField
                        name="visibility"
                        label={t('calendar.visibility')}
                        values={options.visibilities}
                        labels="visibility"
                        selected={notice?.visibility}
                        errors={errors}
                    />
                    <CheckboxField
                        name="is_pinned"
                        label={t('notices.pin')}
                        defaultChecked={notice?.is_pinned}
                    />
                </>
            )}
        </>
    );
}
