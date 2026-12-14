import { useState } from 'react';
import type { FormErrors } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { t } from '@/lib/i18n';
import type { Role, StaffOption } from '@/types';

type Props = {
    roles: Role[];
    staff: StaffOption[];
    errors: FormErrors;
    /** An invited person fills in their own name. */
    withName?: boolean;
};

/** Who the account is for. Choosing a staff record fills in what it already knows. */
export function AccountFields({
    roles,
    staff,
    errors,
    withName = false,
}: Props) {
    const [name, setName] = useState('');
    const [email, setEmail] = useState('');

    function chooseStaff(id: string) {
        const person = staff.find((option) => String(option.id) === id);

        if (person) {
            setName(person.name);
        }

        if (person?.email) {
            setEmail(person.email);
        }
    }

    return (
        <>
            <div className="grid gap-2">
                <Label htmlFor="staff_id">{t('users.staff')}</Label>
                <NativeSelect
                    id="staff_id"
                    name="staff_id"
                    defaultValue=""
                    aria-describedby="staff_hint"
                    onChange={(event) => chooseStaff(event.target.value)}
                >
                    <option value="">{t('users.no_staff')}</option>
                    {staff.map((person) => (
                        <option key={person.id} value={person.id}>
                            {person.name}
                        </option>
                    ))}
                </NativeSelect>
                <p id="staff_hint" className="text-sm text-muted-foreground">
                    {t('users.staff_hint')}
                </p>
                <InputError message={errors.staff_id} />
            </div>
            {withName && (
                <div className="grid gap-2">
                    <Label htmlFor="name">{t('account.full_name')}</Label>
                    <Input
                        id="name"
                        name="name"
                        autoComplete="off"
                        required
                        maxLength={255}
                        value={name}
                        onChange={(event) => setName(event.target.value)}
                    />
                    <InputError message={errors.name} />
                </div>
            )}
            <div className="grid gap-2">
                <Label htmlFor="email">{t('users.email')}</Label>
                <Input
                    id="email"
                    name="email"
                    type="email"
                    autoComplete="off"
                    required
                    maxLength={255}
                    value={email}
                    onChange={(event) => setEmail(event.target.value)}
                />
                <InputError message={errors.email} />
            </div>
            <div className="grid gap-2">
                <Label htmlFor="role">{t('users.role')}</Label>
                <NativeSelect
                    id="role"
                    name="role"
                    defaultValue="staff"
                    aria-describedby="role_hint"
                >
                    {roles.map((role) => (
                        <option key={role} value={role}>
                            {t(`roles.${role}`)}
                        </option>
                    ))}
                </NativeSelect>
                {roles.length > 1 && (
                    <p id="role_hint" className="text-sm text-muted-foreground">
                        {t('users.role_hint')}
                    </p>
                )}
                <InputError message={errors.role} />
            </div>
        </>
    );
}
