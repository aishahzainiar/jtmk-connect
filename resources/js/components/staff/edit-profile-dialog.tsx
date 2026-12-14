import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { FormDialog, type FormErrors } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import { PhotoField } from '@/components/staff/photo-field';
import {
    ExpertiseFields,
    type StaffOptions,
} from '@/components/staff/staff-fields';
import { TextAreaField } from '@/components/text-area-field';
import { RequiredMark, TextField } from '@/components/text-field';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { t } from '@/lib/i18n';
import { update } from '@/routes/staff/profile';

export type Qualification = {
    level: string;
    field: string;
    institution: string;
    year: number | null;
};

/** The texts have one item on each line. */
export const taskLists = [
    'main_tasks',
    'jtmk_tasks',
    'psis_tasks',
    'external_tasks',
    'other_tasks',
] as const;

export type Profile = Record<
    (typeof taskLists)[number] | 'talents',
    string | null
> & { education: Qualification[] };

export type ProfileOptions = {
    levels: string[];
    tracks: StaffOptions['tracks'];
};

type Row = Partial<Qualification> & { key: number };

/** As many qualifications as the person has. */
function EducationFields({
    levels,
    education,
    errors,
}: {
    levels: string[];
    education: Qualification[];
    errors: FormErrors;
}) {
    const [rows, setRows] = useState<Row[]>(
        education.map((item, key) => ({ ...item, key })),
    );

    return (
        <fieldset className="min-w-0 space-y-3 sm:col-span-2">
            <legend className="text-sm font-medium">
                {t('staff_profile.education')}
            </legend>
            {rows.map((row, index) => {
                const name = (field: string) => `education.${index}.${field}`;

                return (
                    <div
                        key={row.key}
                        role="group"
                        aria-label={`${t('staff_profile.education')} ${index + 1}`}
                        className="grid items-start gap-4 rounded-md border border-input p-3 sm:grid-cols-2"
                    >
                        <div className="grid gap-2">
                            <Label htmlFor={name('level')}>
                                {t('staff_profile.level_label')}
                                <RequiredMark />
                            </Label>
                            <NativeSelect
                                id={name('level')}
                                name={name('level')}
                                defaultValue={row.level ?? levels[0]}
                            >
                                {levels.map((level) => (
                                    <option key={level} value={level}>
                                        {t(`staff_profile.level.${level}`)}
                                    </option>
                                ))}
                            </NativeSelect>
                            <InputError message={errors[name('level')]} />
                        </div>
                        <TextField
                            name={name('field')}
                            label={t('staff_profile.field')}
                            errors={errors}
                            required
                            defaultValue={row.field}
                        />
                        <TextField
                            name={name('institution')}
                            label={t('staff_profile.institution')}
                            errors={errors}
                            required
                            defaultValue={row.institution}
                        />
                        <TextField
                            name={name('year')}
                            type="number"
                            label={t('staff_profile.year')}
                            errors={errors}
                            defaultValue={row.year ?? undefined}
                        />
                        <Button
                            type="button"
                            variant="outline"
                            className="w-fit"
                            onClick={() =>
                                setRows(
                                    rows.filter(({ key }) => key !== row.key),
                                )
                            }
                        >
                            <Trash2 aria-hidden="true" />
                            {t('staff_profile.remove_education')}
                        </Button>
                    </div>
                );
            })}
            {rows.length < 10 && (
                <Button
                    type="button"
                    variant="outline"
                    onClick={() =>
                        setRows([
                            ...rows,
                            {
                                key:
                                    Math.max(-1, ...rows.map((r) => r.key)) + 1,
                            },
                        ])
                    }
                >
                    <Plus aria-hidden="true" />
                    {t('staff_profile.add_education')}
                </Button>
            )}
            <InputError message={errors.education} />
        </fieldset>
    );
}

export function EditProfileDialog({
    person,
    profile,
    options,
}: {
    person: {
        id: number;
        name: string;
        photo: string | null;
        areas: string[];
    };
    profile: Profile;
    options: ProfileOptions;
}) {
    return (
        <FormDialog
            label={t('staff_profile.edit')}
            title={t('staff_profile.edit_title', { name: person.name })}
            icon={<Pencil aria-hidden="true" />}
            description={t('staff_profile.edit_hint')}
            submitLabel={t('account.save')}
            form={update.form(person.id)}
            noValidate
        >
            {(errors) => (
                <>
                    <PhotoField
                        name={person.name}
                        photo={person.photo}
                        errors={errors}
                    />
                    <EducationFields
                        levels={options.levels}
                        education={profile.education}
                        errors={errors}
                    />
                    {[...taskLists, 'talents' as const].map((field) => (
                        <TextAreaField
                            key={field}
                            name={field}
                            label={t(`staff_profile.${field}`)}
                            maxLength={2000}
                            defaultValue={profile[field] ?? undefined}
                            errors={errors}
                        />
                    ))}
                    <ExpertiseFields
                        tracks={options.tracks}
                        chosen={person.areas}
                        errors={errors}
                    />
                </>
            )}
        </FormDialog>
    );
}
