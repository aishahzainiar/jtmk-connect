import { Form, Head, Link } from '@inertiajs/react';
import { ToneBadge } from '@/components/badges';
import { ConfirmButton } from '@/components/confirm-button';
import { DataTable } from '@/components/data-table';
import { FilterBar, SearchFilter, SelectFilter } from '@/components/filters';
import { Pagination } from '@/components/pagination';
import { PersonCell } from '@/components/person-cell';
import { Section } from '@/components/section';
import { Button } from '@/components/ui/button';
import { AddUserDialog } from '@/components/users/add-user-dialog';
import { DeleteUserButton } from '@/components/users/delete-user-button';
import { EditUserDialog } from '@/components/users/edit-user-dialog';
import { InviteUserDialog } from '@/components/users/invite-user-dialog';
import { useFilters } from '@/hooks/use-filters';
import { formatDateTime } from '@/lib/dates';
import { t } from '@/lib/i18n';
import users from '@/routes/users';
import invitations from '@/routes/users/invitations';
import type { Paginated, Role, StaffOption } from '@/types';

export type UserDetails = {
    id: number;
    name: string;
    email: string;
    role: Role | null;
    staff_id: number | null;
    staff_name: string | null;
    is_active: boolean;
    two_factor: boolean;
    last_login_at: string | null;
};

type UserRow = UserDetails & {
    can: { update: boolean; role: boolean; delete: boolean };
};

type Invitation = {
    id: number;
    email: string;
    role: Role;
    staff_name: string | null;
    invited_by: string;
    expires_at: string;
    is_expired: boolean;
    can_manage: boolean;
};

type Props = {
    filters: {
        search: string | null;
        role: string | null;
        status: string | null;
    };
    /** Null for people who may not add accounts. */
    accountForm: {
        roles: Role[];
        staff: StaffOption[];
        passwordRules: string;
        hours: number;
    } | null;
    invitations: Invitation[];
    users: Paginated<UserRow>;
};

const roles: Role[] = ['super-admin', 'admin', 'staff'];

function InvitationActions({ invitation }: { invitation: Invitation }) {
    return (
        <div className="flex flex-wrap gap-2">
            <Form
                {...invitations.resend.form(invitation.id)}
                options={{ preserveScroll: true }}
            >
                {({ processing }) => (
                    <Button
                        type="submit"
                        variant="outline"
                        disabled={processing}
                    >
                        {t('users.resend')}
                    </Button>
                )}
            </Form>
            <ConfirmButton
                label={t('users.revoke')}
                title={t('users.revoke_title')}
                description={t('users.revoke_description', {
                    email: invitation.email,
                })}
                form={invitations.destroy.form(invitation.id)}
            />
        </div>
    );
}

function PendingInvitations({ rows }: { rows: Invitation[] }) {
    return (
        <Section title={t('users.invitations')}>
            <DataTable
                caption={t('users.invitations')}
                rows={rows}
                columns={[
                    {
                        header: t('users.email'),
                        primary: true,
                        cell: (row) => (
                            <PersonCell
                                name={row.email}
                                note={row.staff_name}
                            />
                        ),
                    },
                    {
                        header: t('users.role'),
                        cell: (row) => t(`roles.${row.role}`),
                    },
                    {
                        header: t('users.invited_by'),
                        cell: (row) => row.invited_by,
                    },
                    {
                        header: t('users.expires'),
                        className: 'whitespace-nowrap tabular-nums',
                        cell: (row) =>
                            row.is_expired ? (
                                <ToneBadge tone="warning">
                                    {t('users.expired')}
                                </ToneBadge>
                            ) : (
                                formatDateTime(row.expires_at)
                            ),
                    },
                    {
                        header: t('users.actions'),
                        cell: (row) =>
                            row.can_manage ? (
                                <InvitationActions invitation={row} />
                            ) : (
                                '–'
                            ),
                    },
                ]}
            />
        </Section>
    );
}

export default function UsersIndex({
    filters,
    accountForm,
    invitations: pending,
    users: page,
}: Props) {
    const { apply, busy } = useFilters(users.index.url(), filters);

    return (
        <div className="space-y-8">
            <Head title={t('nav.users')} />
            {pending.length > 0 && <PendingInvitations rows={pending} />}
            <div className="space-y-5">
                <div className="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                    <FilterBar>
                        <SearchFilter
                            label={t('users.search')}
                            value={filters.search}
                            onChange={(search) => apply({ search }, 350)}
                        />
                        <SelectFilter
                            label={t('users.role')}
                            value={filters.role}
                            options={roles.map((role) => ({
                                value: role,
                                label: t(`roles.${role}`),
                            }))}
                            onChange={(role) => apply({ role })}
                        />
                        <SelectFilter
                            label={t('common.status')}
                            value={filters.status}
                            options={[
                                { value: 'active', label: t('users.active') },
                                {
                                    value: 'inactive',
                                    label: t('users.inactive'),
                                },
                            ]}
                            onChange={(status) => apply({ status })}
                        />
                    </FilterBar>
                    {accountForm && (
                        <div className="flex flex-wrap gap-3 lg:shrink-0">
                            <InviteUserDialog
                                roles={accountForm.roles}
                                staff={accountForm.staff}
                                hours={accountForm.hours}
                            />
                            <AddUserDialog
                                roles={accountForm.roles}
                                staff={accountForm.staff}
                                passwordRules={accountForm.passwordRules}
                            />
                        </div>
                    )}
                </div>
                <DataTable
                    caption={t('nav.users')}
                    rows={page.data}
                    busy={busy}
                    columns={[
                        {
                            header: t('users.user'),
                            primary: true,
                            cell: (row) => (
                                <Link
                                    href={users.show(row.id)}
                                    className="block min-h-11 break-words hover:underline md:min-h-0"
                                >
                                    <PersonCell
                                        name={row.name}
                                        note={row.email}
                                    />
                                </Link>
                            ),
                        },
                        {
                            header: t('users.role'),
                            cell: (row) =>
                                row.role ? t(`roles.${row.role}`) : '–',
                        },
                        {
                            header: t('users.staff'),
                            cell: (row) => row.staff_name ?? '–',
                        },
                        {
                            header: t('common.status'),
                            cell: (row) => (
                                <ToneBadge
                                    tone={row.is_active ? 'good' : 'neutral'}
                                >
                                    {t(
                                        row.is_active
                                            ? 'users.active'
                                            : 'users.inactive',
                                    )}
                                </ToneBadge>
                            ),
                        },
                        {
                            header: t('users.two_factor'),
                            cell: (row) =>
                                t(row.two_factor ? 'users.on' : 'users.off'),
                        },
                        {
                            header: t('users.last_login'),
                            className: 'whitespace-nowrap tabular-nums',
                            cell: (row) =>
                                row.last_login_at
                                    ? formatDateTime(row.last_login_at)
                                    : t('users.never'),
                        },
                        {
                            header: t('users.actions'),
                            cell: (row) => (
                                // The rows change places after a change, so each popup belongs to one person.
                                <div
                                    key={row.id}
                                    className="flex flex-wrap gap-2"
                                >
                                    {row.can.update && (
                                        <EditUserDialog
                                            user={row}
                                            roles={row.can.role ? roles : []}
                                            staff={accountForm?.staff ?? []}
                                        />
                                    )}
                                    {row.can.delete && (
                                        <DeleteUserButton user={row} />
                                    )}
                                </div>
                            ),
                        },
                    ]}
                />
                <Pagination page={page} />
            </div>
        </div>
    );
}

UsersIndex.layout = { title: t('nav.users') };
