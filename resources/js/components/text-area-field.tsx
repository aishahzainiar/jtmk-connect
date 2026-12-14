import type { FormErrors } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import { RequiredMark } from '@/components/text-field';
import { Label } from '@/components/ui/label';

/** Text of several lines, over the full width of a form. */
export function TextAreaField({
    name,
    label,
    rows = 3,
    maxLength,
    required = false,
    defaultValue,
    errors,
}: {
    name: string;
    label: string;
    rows?: number;
    maxLength: number;
    required?: boolean;
    defaultValue?: string;
    errors: FormErrors;
}) {
    return (
        <div className="grid gap-2 sm:col-span-2">
            <Label htmlFor={name}>
                {label}
                {required && <RequiredMark />}
            </Label>
            <textarea
                id={name}
                name={name}
                rows={rows}
                maxLength={maxLength}
                required={required}
                defaultValue={defaultValue}
                aria-invalid={errors[name] ? true : undefined}
                className="w-full rounded-md border border-input bg-card px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 md:text-sm"
            />
            <InputError message={errors[name]} />
        </div>
    );
}
