import { UserPlus } from 'lucide-react';
import { useState } from 'react';
import { FormDialog, type FormErrors } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import { TextField } from '@/components/text-field';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { t } from '@/lib/i18n';
import { store } from '@/routes/staff';

type Unit = { id: number; name: string };
type Props = { units: Unit[]; designations: string[]; statuses: string[] };

/** An existing unit, or a new one when it is not in the list yet. */
function UnitFields({ units, errors }: { units: Unit[]; errors: FormErrors }) {
    const [isNew, setIsNew] = useState(units.length === 0);

    return (
        <div className="space-y-3 sm:col-span-2">
            {isNew ? (
                <div className="grid items-start gap-5 sm:grid-cols-2">
                    <TextField
                        name="unit_name"
                        label={t('staff.unit_name')}
                        errors={errors}
                        required
                    />
                    <TextField
                        name="unit_code"
                        label={t('staff.unit_code')}
                        hint={t('staff.unit_code_hint')}
                        errors={errors}
                        required
                        maxLength={20}
                    />
                </div>
            ) : (
                <div className="grid gap-2">
                    <Label htmlFor="unit_id">{t('staff.unit')}</Label>
                    <NativeSelect
                        id="unit_id"
                        name="unit_id"
                        defaultValue=""
                        required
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

export function AddStaffDialog({ units, designations, statuses }: Props) {
    return (
        <FormDialog
            label={t('staff.add')}
            icon={<UserPlus aria-hidden="true" />}
            form={store.form()}
        >
            {(errors) => (
                <>
                    <TextField
                        name="full_name"
                        label={t('account.full_name')}
                        errors={errors}
                        required
                    />
                    <TextField
                        name="staff_no"
                        label={t('staff.number')}
                        errors={errors}
                        required
                        maxLength={30}
                    />
                    <TextField
                        name="designation"
                        label={t('staff.designation')}
                        hint={t('staff.designation_hint')}
                        errors={errors}
                        required
                        list="designations"
                    />
                    <datalist id="designations">
                        {designations.map((name) => (
                            <option key={name} value={name} />
                        ))}
                    </datalist>
                    <TextField
                        name="position"
                        label={t('staff.position')}
                        hint={t('staff.position_hint')}
                        errors={errors}
                    />
                    <UnitFields units={units} errors={errors} />
                    <TextField
                        name="email"
                        label={t('staff.email')}
                        errors={errors}
                        type="email"
                    />
                    <TextField
                        name="phone"
                        label={t('staff.phone')}
                        errors={errors}
                        type="tel"
                        maxLength={30}
                    />
                    <div className="grid gap-2">
                        <Label htmlFor="employment_status">
                            {t('staff.employment')}
                        </Label>
                        <NativeSelect
                            id="employment_status"
                            name="employment_status"
                            defaultValue="active"
                        >
                            {statuses.map((status) => (
                                <option key={status} value={status}>
                                    {t(`staff.employment_status.${status}`)}
                                </option>
                            ))}
                        </NativeSelect>
                        <InputError message={errors.employment_status} />
                    </div>
                </>
            )}
        </FormDialog>
    );
}
