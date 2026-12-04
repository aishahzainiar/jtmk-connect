import { Form, Head, Link } from '@inertiajs/react';
import { ChevronLeft } from 'lucide-react';
import { useState, type ReactNode } from 'react';
import { AuditTable, type AuditEntry } from '@/components/audit-table';
import { ToneBadge } from '@/components/badges';
import { ConfirmButton } from '@/components/confirm-button';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { Pagination } from '@/components/pagination';
import { Section } from '@/components/section';
import { Button } from '@/components/ui/button';
import { NativeSelect } from '@/components/ui/native-select';
import { formatDateTime } from '@/lib/dates';
import { t } from '@/lib/i18n';
import users from '@/routes/users';
import type { Paginated, Role, StaffOption } from '@/types';
import type { UserDetails } from './index';

type Account = UserDetails & { staff_id: number | null };

type Props = {
    user: Account;
    can: {
        role: boolean;
        status: boolean;
        staff: boolean;
        password: boolean;
        two_factor: boolean;
    };
    staff: StaffOption[];
    activity: Paginated<AuditEntry> | null;
};

const roles: Role[] = ['staff', 'admin', 'super-admin'];

function Row({
    title,
    hint,
    children,
}: {
    title: string;
    hint?: string;
    children: ReactNode;
}) {
    return (
        <li className="grid gap-3 p-4 md:grid-cols-[1fr_minmax(0,24rem)] md:items-center md:gap-6">
            <div className="min-w-0">
                <p className="text-sm font-medium">{title}</p>
                {hint && (
                    <p className="text-sm break-words text-muted-foreground">
                        {hint}
                    </p>
                )}
            </div>
            <div className="flex flex-wrap gap-2 md:justify-end">
                {children}
            </div>
        </li>
    );
}

function RoleRow({ user }: { user: Account }) {
    const [role, setRole] = useState<Role | null>(user.role);

    return (
        <Row title={t('users.role')} hint={t('users.role_hint')}>
            <NativeSelect
                aria-label={t('users.role')}
                value={role ?? ''}
                onChange={(event) => setRole(event.target.value as Role)}
                className="min-w-0 flex-1"
            >
                {user.role === null && <option value="">–</option>}
                {roles.map((option) => (
                    <option key={option} value={option}>
                        {t(`roles.${option}`)}
                    </option>
                ))}
            </NativeSelect>
            <ConfirmButton
                label={t('users.role_change')}
                title={t('users.role_title', { name: user.name })}
                description={t('users.role_description', {
                    old: user.role ? t(`roles.${user.role}`) : t('common.none'),
                    new: role ? t(`roles.${role}`) : t('common.none'),
                })}
                form={users.role.form(user.id)}
                disabled={role === user.role}
            >
                <input type="hidden" name="role" value={role ?? ''} />
            </ConfirmButton>
        </Row>
    );
}

function StaffRow({ user, staff }: { user: Account; staff: StaffOption[] }) {
    return (
        <Row title={t('users.staff')} hint={t('users.staff_hint')}>
            <Form
                {...users.staff.form(user.id)}
                options={{ preserveScroll: true }}
                className="flex w-full flex-wrap gap-2"
            >
                {({ processing, errors }) => (
                    <>
                        <NativeSelect
                            name="staff_id"
                            aria-label={t('users.staff')}
                            defaultValue={user.staff_id ?? ''}
                            className="min-w-0 flex-1"
                        >
                            <option value="">{t('users.no_staff')}</option>
                            {staff.map((person) => (
                                <option key={person.id} value={person.id}>
                                    {person.name}
                                </option>
                            ))}
                        </NativeSelect>
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={processing}
                        >
                            {t('users.staff_save')}
                        </Button>
                        <InputError
                            message={errors.staff_id}
                            className="w-full"
                        />
                    </>
                )}
            </Form>
        </Row>
    );
}

function PasswordRow({ user }: { user: Account }) {
    return (
        <Row
            title={t('users.password')}
            hint={t('users.password_hint', { email: user.email })}
        >
            <Form
                {...users.passwordReset.form(user.id)}
                options={{ preserveScroll: true }}
                className="grid gap-2"
            >
                {({ processing, errors }) => (
                    <>
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={processing}
                        >
                            {t('users.password_send')}
                        </Button>
                        <InputError message={errors.password} />
                    </>
                )}
            </Form>
        </Row>
    );
}

function StatusRow({ user }: { user: Account }) {
    const key = user.is_active ? 'deactivate' : 'activate';

    return (
        <Row title={t('common.status')} hint={t(`users.${key}_hint`)}>
            <ConfirmButton
                label={t(`users.${key}`)}
                title={t(`users.${key}_title`, { name: user.name })}
                description={t(`users.${key}_hint`)}
                form={users.status.form(user.id)}
                variant={user.is_active ? 'destructive' : 'outline'}
            >
                <input
                    type="hidden"
                    name="is_active"
                    value={user.is_active ? '0' : '1'}
                />
            </ConfirmButton>
        </Row>
    );
}

export default function ShowUser({ user, can, staff, activity }: Props) {
    const details: [string, ReactNode][] = [
        [t('users.email'), user.email],
        [t('users.role'), user.role ? t(`roles.${user.role}`) : '–'],
        [t('users.staff'), user.staff_name ?? '–'],
        [
            t('common.status'),
            <ToneBadge key="status" tone={user.is_active ? 'good' : 'neutral'}>
                {t(user.is_active ? 'users.active' : 'users.inactive')}
            </ToneBadge>,
        ],
        [t('users.two_factor'), t(user.two_factor ? 'users.on' : 'users.off')],
        [
            t('users.last_login'),
            user.last_login_at
                ? formatDateTime(user.last_login_at)
                : t('users.never'),
        ],
    ];

    return (
        <div className="space-y-8">
            <Head title={user.name} />
            <div>
                <Link
                    href={users.index()}
                    className="inline-flex min-h-11 items-center gap-1 text-sm font-medium text-primary hover:underline md:min-h-9"
                >
                    <ChevronLeft className="size-4" aria-hidden="true" />
                    {t('users.back')}
                </Link>
                <h2 className="text-xl font-semibold tracking-tight break-words text-navy">
                    {user.name}
                </h2>
            </div>

            <Section title={t('users.details')}>
                <dl className="grid gap-x-6 gap-y-4 rounded-lg border bg-card p-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                    {details.map(([label, value]) => (
                        <div key={label} className="min-w-0">
                            <dt className="text-muted-foreground">{label}</dt>
                            <dd className="break-words">{value}</dd>
                        </div>
                    ))}
                </dl>
            </Section>

            {Object.values(can).some(Boolean) && (
                <Section title={t('users.access')}>
                    {!can.role && !can.status && (
                        <p className="text-sm text-muted-foreground">
                            {t('users.own_account')}
                        </p>
                    )}
                    <ul className="divide-y rounded-lg border bg-card">
                        {can.role && (
                            <RoleRow key={`role-${user.role}`} user={user} />
                        )}
                        {can.staff && (
                            <StaffRow
                                key={`staff-${user.staff_id}`}
                                user={user}
                                staff={staff}
                            />
                        )}
                        {can.password && <PasswordRow user={user} />}
                        {can.two_factor && (
                            <Row
                                title={t('users.two_factor')}
                                hint={t('users.two_factor_hint')}
                            >
                                <ConfirmButton
                                    label={t('users.two_factor_button')}
                                    title={t('users.two_factor_title', {
                                        name: user.name,
                                    })}
                                    description={t('users.two_factor_confirm')}
                                    form={users.twoFactor.form(user.id)}
                                />
                            </Row>
                        )}
                        {can.status && <StatusRow user={user} />}
                    </ul>
                </Section>
            )}

            {activity && (
                <Section title={t('users.activity')}>
                    {activity.total === 0 ? (
                        <EmptyState title={t('users.no_activity')} hint="" />
                    ) : (
                        <div className="space-y-4">
                            <AuditTable
                                caption={t('users.activity')}
                                entries={activity.data}
                            />
                            <Pagination page={activity} />
                        </div>
                    )}
                </Section>
            )}
        </div>
    );
}

ShowUser.layout = { title: t('nav.users') };
