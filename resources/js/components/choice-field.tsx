import type { FormErrors } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import { RequiredMark } from '@/components/text-field';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { t } from '@/lib/i18n';

/** A list to choose one value from. */
export function ChoiceField({
    name,
    label,
    values,
    labels,
    selected,
    errors,
}: {
    name: string;
    label: string;
    values: string[];
    /** Where the translations of the values are. */
    labels: string;
    selected?: string;
    errors: FormErrors;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={name}>
                {label}
                <RequiredMark />
            </Label>
            <NativeSelect
                id={name}
                name={name}
                required
                defaultValue={selected}
                aria-invalid={errors[name] ? true : undefined}
            >
                {values.map((value) => (
                    <option key={value} value={value}>
                        {t(`${labels}.${value}`)}
                    </option>
                ))}
            </NativeSelect>
            <InputError message={errors[name]} />
        </div>
    );
}
