import { useState } from 'react';
import type { FormErrors } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import { StaffPicker } from '@/components/staff-picker';
import { TextAreaField } from '@/components/text-area-field';
import { RequiredMark, TextField } from '@/components/text-field';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { t } from '@/lib/i18n';
import { planStatuses, type ActionPlan } from '@/types/action-plans';

/** How the program went. The people in charge fill in only this. */
export function ProgressFields({
    plan,
    errors,
}: {
    plan?: ActionPlan;
    errors: FormErrors;
}) {
    const [status, setStatus] = useState<string>(plan?.status ?? 'planned');

    return (
        <>
            <div className="grid gap-2">
                <Label htmlFor="status">
                    {t('common.status')}
                    <RequiredMark />
                </Label>
                <NativeSelect
                    id="status"
                    name="status"
                    value={status}
                    onChange={(event) => setStatus(event.target.value)}
                    aria-invalid={errors.status ? true : undefined}
                >
                    {planStatuses.map((value) => (
                        <option key={value} value={value}>
                            {t(`action_plans.status.${value}`)}
                        </option>
                    ))}
                </NativeSelect>
                <InputError message={errors.status} />
            </div>
            {status === 'postponed' && (
                <TextField
                    name="postponed_to"
                    type="date"
                    label={t('action_plans.postponed_to')}
                    hint={t('action_plans.postponed_to_hint')}
                    defaultValue={plan?.postponed_to ?? undefined}
                    errors={errors}
                />
            )}
            <TextAreaField
                name="note"
                label={t('action_plans.note')}
                maxLength={1000}
                required={status === 'postponed' || status === 'cancelled'}
                defaultValue={plan?.note ?? undefined}
                errors={errors}
            />
        </>
    );
}

function NeedField({
    name,
    label,
    defaultChecked,
}: {
    name: string;
    label: string;
    defaultChecked: boolean;
}) {
    return (
        <label className="flex min-h-11 items-center gap-3 text-sm font-medium">
            <input
                type="checkbox"
                name={name}
                value="1"
                defaultChecked={defaultChecked}
                className="size-4 accent-primary"
            />
            {label}
        </label>
    );
}

export function PlanFields({
    staff,
    plan,
    errors,
}: {
    staff: { id: number; name: string }[];
    plan?: ActionPlan;
    errors: FormErrors;
}) {
    return (
        <>
            <div className="sm:col-span-2">
                <TextField
                    name="title"
                    label={t('action_plans.title')}
                    defaultValue={plan?.title}
                    required
                    errors={errors}
                />
            </div>
            <TextField
                name="start_date"
                type="date"
                label={t('action_plans.start_date')}
                defaultValue={plan?.start_date}
                required
                errors={errors}
            />
            <TextField
                name="end_date"
                type="date"
                label={t('action_plans.end_date')}
                hint={t('attendance.end_date_hint')}
                defaultValue={
                    plan && plan.end_date !== plan.start_date
                        ? plan.end_date
                        : undefined
                }
                errors={errors}
            />
            <TextField
                name="session"
                label={t('action_plans.session')}
                hint={t('action_plans.session_hint')}
                maxLength={100}
                defaultValue={plan?.session ?? undefined}
                errors={errors}
            />
            <TextField
                name="committee"
                label={t('action_plans.committee')}
                hint={t('action_plans.committee_hint')}
                defaultValue={plan?.committee ?? undefined}
                errors={errors}
            />
            <TextField
                name="kpi"
                label={t('action_plans.kpi')}
                defaultValue={plan?.kpi ?? undefined}
                errors={errors}
            />
            <TextField
                name="budget"
                label={t('action_plans.budget')}
                hint={t('action_plans.budget_hint')}
                defaultValue={plan?.budget ?? undefined}
                errors={errors}
            />
            <StaffPicker
                label={t('action_plans.staff')}
                showLabel
                hint={t('action_plans.staff_hint')}
                staff={staff}
                selected={plan?.staff}
                errors={errors}
            />
            <NeedField
                name="needs_proposal"
                label={t('action_plans.needs_proposal')}
                defaultChecked={plan?.needs_proposal ?? true}
            />
            <NeedField
                name="needs_report"
                label={t('action_plans.needs_report')}
                defaultChecked={plan?.needs_report ?? true}
            />
            <ProgressFields plan={plan} errors={errors} />
        </>
    );
}
