import { Pencil } from 'lucide-react';
import { FormDialog } from '@/components/form-dialog';
import { PhotoField } from '@/components/staff/photo-field';
import {
    StaffFields,
    type StaffDetails,
    type StaffOptions,
} from '@/components/staff/staff-fields';
import { t } from '@/lib/i18n';
import { update } from '@/routes/staff';

type Props = {
    staff: StaffDetails & { id: number; unit: string };
    options: StaffOptions;
};

export function EditStaffDialog({ staff, options }: Props) {
    // A unit that is no longer in use is not in the list, but this person may keep it.
    const units = options.units.some(({ id }) => id === staff.unit_id)
        ? options.units
        : [...options.units, { id: staff.unit_id, name: staff.unit }];

    return (
        <FormDialog
            label={t('staff.edit')}
            title={t('staff.edit_title', { name: staff.full_name })}
            icon={<Pencil aria-hidden="true" />}
            description={t('staff.required_hint')}
            submitLabel={t('account.save')}
            form={update.form(staff.id)}
            noValidate
        >
            {(errors) => (
                <>
                    <PhotoField
                        name={staff.full_name}
                        photo={staff.photo}
                        errors={errors}
                    />
                    <StaffFields
                        options={{ ...options, units }}
                        errors={errors}
                        staff={staff}
                    />
                </>
            )}
        </FormDialog>
    );
}
