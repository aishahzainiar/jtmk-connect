import { UserPlus } from 'lucide-react';
import { FormDialog } from '@/components/form-dialog';
import {
    StaffFields,
    type StaffOptions,
} from '@/components/staff/staff-fields';
import { t } from '@/lib/i18n';
import { store } from '@/routes/staff';

export function AddStaffDialog({ options }: { options: StaffOptions }) {
    return (
        <FormDialog
            label={t('staff.add')}
            icon={<UserPlus aria-hidden="true" />}
            description={t('staff.required_hint')}
            form={store.form()}
            noValidate
        >
            {(errors) => <StaffFields options={options} errors={errors} />}
        </FormDialog>
    );
}
