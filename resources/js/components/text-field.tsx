import type { ComponentProps } from 'react';
import type { FormErrors } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export function RequiredMark() {
    return (
        <span aria-hidden="true" className="text-destructive">
            *
        </span>
    );
}

/** A text input with its label, hint and error message. */
export function TextField({
    name,
    label,
    hint,
    errors,
    ...props
}: {
    name: string;
    label: string;
    hint?: string;
    errors: FormErrors;
} & ComponentProps<typeof Input>) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={name}>
                {label}
                {props.required && <RequiredMark />}
            </Label>
            <Input
                id={name}
                name={name}
                autoComplete="off"
                maxLength={255}
                aria-invalid={errors[name] ? true : undefined}
                aria-describedby={hint ? `${name}_hint` : undefined}
                {...props}
            />
            {hint && (
                <p
                    id={`${name}_hint`}
                    className="text-sm text-muted-foreground"
                >
                    {hint}
                </p>
            )}
            <InputError message={errors[name]} />
        </div>
    );
}
