import { UserPlus } from 'lucide-react';
import { AccountFields } from '@/components/account-fields';
import { FormDialog } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Label } from '@/components/ui/label';
import { t } from '@/lib/i18n';
import { store } from '@/routes/users';
import type { Role, StaffOption } from '@/types';

type Props = { roles: Role[]; staff: StaffOption[]; passwordRules: string };

export function AddUserDialog({ roles, staff, passwordRules }: Props) {
    return (
        <FormDialog
            label={t('users.add')}
            icon={<UserPlus aria-hidden="true" />}
            description={t('users.add_description')}
            form={store.form()}
            resetOnError={['password', 'password_confirmation']}
        >
            {(errors) => (
                <>
                    <AccountFields
                        roles={roles}
                        staff={staff}
                        errors={errors}
                        withName
                    />
                    <div className="grid gap-2">
                        <Label htmlFor="password">
                            {t('users.first_password')}
                        </Label>
                        <PasswordInput
                            id="password"
                            name="password"
                            autoComplete="new-password"
                            required
                            passwordrules={passwordRules}
                        />
                        <InputError message={errors.password} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="password_confirmation">
                            {t('account.confirm_password')}
                        </Label>
                        <PasswordInput
                            id="password_confirmation"
                            name="password_confirmation"
                            autoComplete="new-password"
                            required
                            passwordrules={passwordRules}
                        />
                    </div>
                </>
            )}
        </FormDialog>
    );
}
