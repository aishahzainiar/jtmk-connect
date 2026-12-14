import { useState } from 'react';
import type { FormErrors } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import { RequiredMark, TextField } from '@/components/text-field';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { t } from '@/lib/i18n';

export type Unit = { id: number; name: string };

/** What can be chosen in the form. */
export type StaffOptions = {
    units: Unit[];
    designations: string[];
    positions: string[];
};

export type StaffDetails = {
    staff_no: string;
    full_name: string;
    designation: string;
    position: string | null;
    unit_id: number;
    /** Microsoft 365. */
    email: string | null;
    /** MyGovUC. */
    official_email: string | null;
    phone: string | null;
    date_of_birth: string | null;
    /** The address of the photo. */
    photo: string | null;
};

/** An existing unit, or a new one when it is not in the list yet. */
function UnitFields({
    units,
    errors,
    unitId,
}: {
    units: Unit[];
    errors: FormErrors;
    unitId?: number;
}) {
    const [isNew, setIsNew] = useState(units.length === 0);

    return (
        <div className="space-y-3 sm:col-span-2">
            {isNew ? (
                <TextField
                    name="unit_name"
                    label={t('staff.unit')}
                    errors={errors}
                    required
                />
            ) : (
                <div className="grid gap-2">
                    <Label htmlFor="unit_id">
                        {t('staff.unit')}
                        <RequiredMark />
                    </Label>
                    <NativeSelect
                        id="unit_id"
                        name="unit_id"
                        defaultValue={unitId ?? ''}
                        required
                        aria-invalid={errors.unit_id ? true : undefined}
                    >
                        <option value="" disabled>
                            {t('staff.choose_unit')}
                        </option>
                        {units.map((unit) => (
                            <option key={unit.id} value={unit.id}>
                                {unit.name}
                            </option>
                        ))}
                    </NativeSelect>
                    <InputError message={errors.unit_id} />
                </div>
            )}
            {units.length > 0 && (
                <Button
                    type="button"
                    variant="outline"
                    onClick={() => setIsNew(!isNew)}
                >
                    {t(isNew ? 'staff.existing_unit' : 'staff.new_unit')}
                </Button>
            )}
        </div>
    );
}

/** A value that other staff already have, or a new one when it is not in the list yet. */
function ChoiceField({
    name,
    options,
    value,
    errors,
    required = false,
}: {
    name: 'designation' | 'position';
    options: string[];
    value?: string | null;
    errors: FormErrors;
    required?: boolean;
}) {
    const [isNew, setIsNew] = useState(options.length === 0);
    const choices =
        value && !options.includes(value) ? [...options, value] : options;

    return (
        <div className="space-y-3">
            {isNew ? (
                <TextField
                    name={name}
                    label={t(`staff.${name}`)}
                    hint={t(`staff.${name}_hint`)}
                    errors={errors}
                    required={required}
                />
            ) : (
                <div className="grid gap-2">
                    <Label htmlFor={name}>
                        {t(`staff.${name}`)}
                        {required && <RequiredMark />}
                    </Label>
                    <NativeSelect
                        id={name}
                        name={name}
                        defaultValue={value ?? ''}
                        required={required}
                        aria-invalid={errors[name] ? true : undefined}
                    >
                        <option value="" disabled={required}>
                            {t(`staff.choose_${name}`)}
                        </option>
                        {choices.map((choice) => (
                            <option key={choice} value={choice}>
                                {choice}
                            </option>
                        ))}
                    </NativeSelect>
                    <InputError message={errors[name]} />
                </div>
            )}
            {options.length > 0 && (
                <Button
                    type="button"
                    variant="outline"
                    onClick={() => setIsNew(!isNew)}
                >
                    {t(`staff.${isNew ? 'existing' : 'new'}_${name}`)}
                </Button>
            )}
        </div>
    );
}

/** The fields for adding and editing staff. */
export function StaffFields({
    options,
    errors,
    staff,
}: {
    options: StaffOptions;
    errors: FormErrors;
    /** The record being edited. */
    staff?: StaffDetails;
}) {
    return (
        <>
            <TextField
                name="full_name"
                defaultValue={staff?.full_name ?? ''}
                label={t('staff.full_name')}
                errors={errors}
                required
            />
            <TextField
                name="staff_no"
                defaultValue={staff?.staff_no ?? ''}
                label={t('staff.number')}
                errors={errors}
                required
                maxLength={30}
            />
            <ChoiceField
                name="designation"
                options={options.designations}
                value={staff?.designation}
                errors={errors}
                required
            />
            <ChoiceField
                name="position"
                options={options.positions}
                value={staff?.position}
                errors={errors}
            />
            <UnitFields
                units={options.units}
                errors={errors}
                unitId={staff?.unit_id}
            />
            <TextField
                name="email"
                defaultValue={staff?.email ?? ''}
                label={t('staff.email')}
                errors={errors}
                type="email"
            />
            <TextField
                name="official_email"
                defaultValue={staff?.official_email ?? ''}
                label={t('staff.official_email')}
                errors={errors}
                type="email"
            />
            <TextField
                name="phone"
                defaultValue={staff?.phone ?? ''}
                label={t('staff.phone')}
                errors={errors}
                type="tel"
                maxLength={30}
            />
            <TextField
                name="date_of_birth"
                defaultValue={staff?.date_of_birth ?? ''}
                label={t('staff.date_of_birth')}
                hint={t('staff.date_of_birth_hint')}
                errors={errors}
                type="date"
            />
        </>
    );
}
