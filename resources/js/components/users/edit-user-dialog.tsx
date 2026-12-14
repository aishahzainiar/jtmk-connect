import { Pencil } from 'lucide-react';
import { AccountFields } from '@/components/account-fields';
import { FormDialog } from '@/components/form-dialog';
import { t } from '@/lib/i18n';
import { update } from '@/routes/users';
import type { Role, StaffOption } from '@/types';

type Props = {
    user: {
        id: number;
        name: string;
        email: string;
        role: Role | null;
        staff_id: number | null;
        staff_name: string | null;
    };
    /** Empty when the role may not be changed. */
    roles: Role[];
    /** Staff without an account. */
    staff: StaffOption[];
};

export function EditUserDialog({ user, roles, staff }: Props) {
    const choices =
        user.staff_id !== null && user.staff_name !== null
            ? [
                  { id: user.staff_id, name: user.staff_name, email: null },
                  ...staff,
              ]
            : staff;

    return (
        <FormDialog
            label={t('users.edit')}
            title={t('users.edit_title', { name: user.name })}
            icon={<Pencil aria-hidden="true" />}
            description={t('users.edit_description')}
            submitLabel={t('account.save')}
            form={update.form(user.id)}
        >
            {(errors) => (
                <AccountFields
                    roles={roles}
                    staff={choices}
                    errors={errors}
                    withName
                    account={user}
                />
            )}
        </FormDialog>
    );
}
