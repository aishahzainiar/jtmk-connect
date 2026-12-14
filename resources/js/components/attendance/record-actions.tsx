import { CircleCheck, Pencil, Plus, Trash2 } from 'lucide-react';
import {
    RecordFields,
    type RecordOptions,
} from '@/components/attendance/record-fields';
import { ConfirmButton } from '@/components/confirm-button';
import { FormDialog } from '@/components/form-dialog';
import { formatRange } from '@/lib/dates';
import { t } from '@/lib/i18n';
import { destroy, store, update, verify } from '@/routes/attendance';
import type { AttendanceRecord } from '@/types';

const summaryOf = (record: AttendanceRecord) =>
    [
        record.staff_name,
        record.category.name,
        formatRange(record.start_date, record.end_date),
    ].join(', ');

export function AddRecordDialog({
    options,
    day,
}: {
    options: RecordOptions;
    day: string;
}) {
    return (
        <FormDialog
            label={t('attendance.add')}
            icon={<Plus aria-hidden="true" />}
            description={t(
                options.staff ? 'attendance.add_hint' : 'attendance.add_own',
            )}
            form={store.form()}
            noValidate
        >
            {(errors) => (
                <RecordFields options={options} errors={errors} day={day} />
            )}
        </FormDialog>
    );
}

/** For Super Admins. Give it the record as its key: rows change places, and each popup belongs to one record. */
export function RecordActions({
    record,
    options,
    isWaiting = false,
}: {
    record: AttendanceRecord;
    options: RecordOptions;
    isWaiting?: boolean;
}) {
    return (
        <div className="flex flex-wrap gap-2">
            {isWaiting && (
                <ConfirmButton
                    label={t('attendance.verify')}
                    title={t('attendance.verify_title')}
                    description={t('attendance.verify_description', {
                        record: summaryOf(record),
                    })}
                    form={verify.form(record.id)}
                    icon={<CircleCheck aria-hidden="true" />}
                />
            )}
            <FormDialog
                label={t('attendance.edit')}
                title={t('attendance.edit_title', { name: record.staff_name })}
                icon={<Pencil aria-hidden="true" />}
                description={t('staff.required_hint')}
                submitLabel={t('account.save')}
                form={update.form(record.id)}
                noValidate
            >
                {(errors) => (
                    <RecordFields
                        options={options}
                        errors={errors}
                        record={record}
                    />
                )}
            </FormDialog>
            <ConfirmButton
                label={t('attendance.delete')}
                title={t('attendance.delete_title')}
                description={t('attendance.delete_description', {
                    record: summaryOf(record),
                })}
                form={destroy.form(record.id)}
                variant="destructive"
                icon={<Trash2 aria-hidden="true" />}
            />
        </div>
    );
}
