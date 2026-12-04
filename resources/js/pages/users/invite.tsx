import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import users from '@/routes/users';
import { store } from '@/routes/users/invitations';
import type { Role, StaffOption } from '@/types';

type Props = { roles: Role[]; staff: StaffOption[]; hours: number };

export default function InviteUser({ roles, staff, hours }: Props) {
    const [email, setEmail] = useState('');

    function chooseStaff(id: string) {
        const person = staff.find((option) => String(option.id) === id);

        if (person?.email) {
            setEmail(person.email);
        }
    }

    return (
        <div className="max-w-xl space-y-6">
            <Head title={t('users.invite')} />
            <p className="text-sm text-muted-foreground">
                {t('users.invite_description', { hours })}
            </p>
            <Form {...store.form()} className="space-y-6">
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="staff_id">{t('users.staff')}</Label>
                            <NativeSelect
                                id="staff_id"
                                name="staff_id"
                                defaultValue=""
                                aria-describedby="staff_hint"
                                onChange={(event) =>
                                    chooseStaff(event.target.value)
                                }
                            >
                                <option value="">{t('users.no_staff')}</option>
                                {staff.map((person) => (
                                    <option key={person.id} value={person.id}>
                                        {person.name}
                                    </option>
                                ))}
                            </NativeSelect>
                            <p
                                id="staff_hint"
                                className="text-sm text-muted-foreground"
                            >
                                {t('users.staff_hint')}
                            </p>
                            <InputError message={errors.staff_id} />
                        </div>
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
                                onChange={(event) =>
                                    setEmail(event.target.value)
                                }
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
                                <p
                                    id="role_hint"
                                    className="text-sm text-muted-foreground"
                                >
                                    {t('users.role_hint')}
                                </p>
                            )}
                            <InputError message={errors.role} />
                        </div>
                        <div className="flex flex-wrap gap-3">
                            <Button type="submit" disabled={processing}>
                                {processing && <Spinner />}
                                {t('users.send_invitation')}
                            </Button>
                            <Button variant="outline" asChild>
                                <Link href={users.index()}>
                                    {t('users.cancel')}
                                </Link>
                            </Button>
                        </div>
                    </>
                )}
            </Form>
        </div>
    );
}

InviteUser.layout = { title: t('users.invite') };
