import { useState } from 'react';
import type { FormErrors } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import { RequiredMark, TextField } from '@/components/text-field';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { AttendanceRecord } from '@/types';

export type RecordOptions = {
    /** Only movements have times. Everything else is for whole days. */
    categories: { code: string; name: string; has_times: boolean }[];
    /** Null for people who add records for themselves only. */
    staff: { id: number; name: string }[] | null;
};

export function RecordFields({
    options,
    errors,
    day,
    record,
}: {
    options: RecordOptions;
    errors: FormErrors;
    /** The first date of a new record. */
    day?: string;
    /** The record being edited. It stays with the same person. */
    record?: AttendanceRecord;
}) {
    const [code, setCode] = useState(record?.category.code ?? '');
    // A category that is no longer offered is not in the list, but this record may keep it.
    const categories =
        !record || options.categories.some((item) => item.code === code)
            ? options.categories
            : [
                  ...options.categories,
                  { ...record.category, has_times: record.start_time !== null },
              ];
    const people = record ? null : options.staff;
    const hasTimes = categories.find((item) => item.code === code)?.has_times;

    return (
        <>
            {people && (
                <div className="grid gap-2">
                    <Label htmlFor="staff_id">
                        {t('attendance.staff')}
                        <RequiredMark />
                    </Label>
                    <NativeSelect
                        id="staff_id"
                        name="staff_id"
                        required
                        defaultValue=""
                        aria-invalid={errors.staff_id ? true : undefined}
                    >
                        <option value="">{t('attendance.choose_staff')}</option>
                        {people.map((person) => (
                            <option key={person.id} value={person.id}>
                                {person.name}
                            </option>
                        ))}
                    </NativeSelect>
                    <InputError message={errors.staff_id} />
                </div>
            )}
            {/* Without a person to choose, it takes the whole row, so the dates and times stay in pairs. */}
            <div className={cn('grid gap-2', !people && 'sm:col-span-2')}>
                <Label htmlFor="category">
                    {t('common.category')}
                    <RequiredMark />
                </Label>
                <NativeSelect
                    id="category"
                    name="category"
                    required
                    value={code}
                    onChange={(event) => setCode(event.target.value)}
                    aria-invalid={errors.category ? true : undefined}
                >
                    <option value="">{t('attendance.choose_category')}</option>
                    {categories.map((category) => (
                        <option key={category.code} value={category.code}>
                            {category.name}
                        </option>
                    ))}
                </NativeSelect>
                <InputError message={errors.category} />
            </div>
            <TextField
                name="start_date"
                type="date"
                label={t('calendar.start_date')}
                errors={errors}
                required
                defaultValue={record?.start_date ?? day}
            />
            <TextField
                name="end_date"
                type="date"
                label={t('calendar.end_date')}
                hint={t('attendance.end_date_hint')}
                errors={errors}
                defaultValue={record?.end_date}
            />
            {hasTimes && (
                <>
                    <TextField
                        name="start_time"
                        type="time"
                        label={t('calendar.start_time')}
                        hint={t('calendar.time_hint')}
                        errors={errors}
                        defaultValue={record?.start_time ?? undefined}
                    />
                    <TextField
                        name="end_time"
                        type="time"
                        label={t('calendar.end_time')}
                        errors={errors}
                        defaultValue={record?.end_time ?? undefined}
                    />
                </>
            )}
            <div className="sm:col-span-2">
                <TextField
                    name="details"
                    label={t('attendance.details')}
                    hint={t('attendance.details_hint')}
                    errors={errors}
                    defaultValue={record?.details ?? undefined}
                />
            </div>
        </>
    );
}
