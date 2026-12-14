import { Mail } from 'lucide-react';
import { AccountFields } from '@/components/account-fields';
import { FormDialog } from '@/components/form-dialog';
import { t } from '@/lib/i18n';
import { store } from '@/routes/users/invitations';
import type { Role, StaffOption } from '@/types';

type Props = { roles: Role[]; staff: StaffOption[]; hours: number };

export function InviteUserDialog({ roles, staff, hours }: Props) {
    return (
        <FormDialog
            label={t('users.invite')}
            icon={<Mail aria-hidden="true" />}
            description={t('users.invite_description', { hours })}
            submitLabel={t('users.send_invitation')}
            form={store.form()}
            variant="outline"
        >
            {(errors) => (
                <AccountFields roles={roles} staff={staff} errors={errors} />
            )}
        </FormDialog>
    );
}
