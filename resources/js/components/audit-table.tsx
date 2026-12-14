import { DataTable } from '@/components/data-table';
import { formatDateTime, weekdays } from '@/lib/dates';
import { t } from '@/lib/i18n';

type AuditValue = string | number | boolean | number[] | null;

export type AuditEntry = {
    event: string;
    user: string | null;
    subject: string | null;
    changes: { field: string; old: AuditValue; new: AuditValue }[];
    ip_address: string | null;
    created_at: string;
};

function formatValue(field: string, value: AuditValue): string {
    if (value === null || value === '') {
        return t('common.none');
    }

    if (Array.isArray(value)) {
        return value.map((day) => weekdays[day - 1]).join(', ');
    }

    if (field === 'role') {
        return t(`roles.${String(value)}`);
    }

    if (field === 'photo') {
        return t(`staff.photo_change.${String(value)}`);
    }

    if (field === 'expertise') {
        return String(value)
            .split(',')
            .map((area) => t(`experts.area.${area}`))
            .join(', ');
    }

    if (field === 'event_type') {
        return t(`calendar.type.${String(value)}`);
    }

    if (field === 'announcement_action_for') {
        return t(`announcements.action_for.${String(value)}`);
    }

    if (field === 'announcement_type') {
        return t(`announcements.type.${String(value)}`);
    }

    if (
        ['notice_category', 'notice_priority', 'notice_status'].includes(field)
    ) {
        return t(`notices.${field.replace('notice_', '')}.${String(value)}`);
    }

    if (field.endsWith('_visibility') && !field.startsWith('medical')) {
        return t(`visibility.${String(value)}`);
    }

    if (field === 'medical_leave_visibility') {
        return t(`system.medical_${String(value)}`);
    }

    if (typeof value === 'boolean') {
        return t(value ? 'common.yes' : 'common.no');
    }

    return String(value);
}

function Changes({ changes }: { changes: AuditEntry['changes'] }) {
    return (
        <ul className="space-y-1">
            {changes.map((change) => (
                <li key={change.field} className="break-words">
                    {t(change.old === null ? 'audit.set' : 'audit.change', {
                        field: t(`audit.field.${change.field}`),
                        old: formatValue(change.field, change.old),
                        new: formatValue(change.field, change.new),
                    })}
                </li>
            ))}
        </ul>
    );
}

export function AuditTable({
    caption,
    entries,
    busy,
    empty,
}: {
    caption: string;
    entries: AuditEntry[];
    busy?: boolean;
    empty?: string;
}) {
    return (
        <DataTable
            caption={caption}
            rows={entries}
            busy={busy}
            empty={empty}
            columns={[
                {
                    header: t('audit.action'),
                    primary: true,
                    cell: (row) => (
                        <span className="font-medium">
                            {t(`audit.event.${row.event}`)}
                        </span>
                    ),
                },
                {
                    header: t('audit.when'),
                    className: 'whitespace-nowrap tabular-nums',
                    cell: (row) => formatDateTime(row.created_at),
                },
                {
                    header: t('audit.who'),
                    cell: (row) => row.user ?? t('audit.system'),
                },
                {
                    header: t('audit.subject'),
                    className: 'break-words',
                    cell: (row) => row.subject ?? '–',
                },
                {
                    header: t('audit.changes'),
                    cell: (row) =>
                        row.changes.length === 0 ? (
                            '–'
                        ) : (
                            <Changes changes={row.changes} />
                        ),
                },
                {
                    header: t('audit.ip'),
                    className: 'whitespace-nowrap tabular-nums',
                    cell: (row) => row.ip_address ?? '–',
                },
            ]}
        />
    );
}
