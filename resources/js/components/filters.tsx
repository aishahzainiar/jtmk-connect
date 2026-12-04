import { Search } from 'lucide-react';
import { useId, type ReactNode } from 'react';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { t } from '@/lib/i18n';

type Option = { value: string; label: string };

export function FilterBar({ children }: { children: ReactNode }) {
    return (
        <div
            role="search"
            className="grid grid-cols-2 items-end gap-3 md:flex md:flex-wrap"
        >
            {children}
        </div>
    );
}

export function SearchFilter({
    label,
    value,
    onChange,
}: {
    label: string;
    value?: string | null;
    onChange: (value: string) => void;
}) {
    const id = useId();

    return (
        <div className="col-span-2 grid gap-1.5 md:w-72">
            <Label htmlFor={id}>{label}</Label>
            <div className="relative">
                <Search
                    className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    aria-hidden="true"
                />
                <Input
                    id={id}
                    type="search"
                    maxLength={100}
                    defaultValue={value ?? ''}
                    onChange={(event) => onChange(event.target.value)}
                    className="pl-9"
                />
            </div>
        </div>
    );
}

export function DateFilter({
    value,
    onChange,
    type = 'date',
    clearable = false,
}: {
    value: string;
    onChange: (value: string) => void;
    type?: 'date' | 'month';
    /** Emptying the field removes the filter. */
    clearable?: boolean;
}) {
    const id = useId();

    return (
        <div className="grid gap-1.5 md:w-44">
            <Label htmlFor={id}>
                {t(type === 'date' ? 'common.date' : 'common.month')}
            </Label>
            <Input
                id={id}
                // Re-mount when the page changes the date, for example through "Hari ini".
                key={value}
                type={type}
                defaultValue={value}
                min={type === 'date' ? '2000-01-02' : '2000-02'}
                max={type === 'date' ? '2099-12-31' : '2099-12'}
                onChange={(event) => {
                    // A half-typed date is empty or out of range, so wait for a full one.
                    if (
                        event.target.validity.valid &&
                        (event.target.value || clearable)
                    ) {
                        onChange(event.target.value);
                    }
                }}
            />
        </div>
    );
}

export function SelectFilter({
    label,
    value,
    options,
    onChange,
    allLabel = t('common.all'),
}: {
    label: string;
    value?: string | null;
    options: Option[];
    onChange: (value: string) => void;
    /** Pass null when the list has no "all" choice. */
    allLabel?: string | null;
}) {
    const id = useId();

    return (
        <div className="grid min-w-0 gap-1.5 md:w-52">
            <Label htmlFor={id}>{label}</Label>
            <NativeSelect
                id={id}
                value={value ?? ''}
                onChange={(event) => onChange(event.target.value)}
            >
                {allLabel !== null && <option value="">{allLabel}</option>}
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </NativeSelect>
        </div>
    );
}
