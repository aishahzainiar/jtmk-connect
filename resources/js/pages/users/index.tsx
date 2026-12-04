import { Head } from '@inertiajs/react';
import { ToneBadge } from '@/components/badges';
import { DataTable } from '@/components/data-table';
import { Pagination } from '@/components/pagination';
import { PersonCell } from '@/components/person-cell';
import { formatDateTime } from '@/lib/dates';
import { t } from '@/lib/i18n';
import type { Paginated, Role } from '@/types';

type Props = {
    users: Paginated<{
        name: string;
        email: string;
        role: Role | null;
        staff_name: string | null;
        is_active: boolean;
        two_factor: boolean;
        last_login_at: string | null;
    }>;
};

export default function UsersIndex({ users }: Props) {
    return (
        <div className="space-y-5">
            <Head title={t('nav.users')} />
            <DataTable
                caption={t('nav.users')}
                rows={users.data}
                columns={[
                    {
                        header: t('users.user'),
                        primary: true,
                        cell: (row) => (
                            <PersonCell name={row.name} note={row.email} />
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
                ]}
            />
            <Pagination page={users} />
        </div>
    );
}

UsersIndex.layout = { title: t('nav.users') };
