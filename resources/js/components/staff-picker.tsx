import { useState } from 'react';
import type { FormErrors } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';

type Person = { id: number; name: string };

/** A list with a search field to choose several people from. Sent as staff_ids[]. */
export function StaffPicker({
    label,
    showLabel = false,
    hint,
    staff,
    selected = [],
    errors,
}: {
    label: string;
    /** When nothing above the list says what it is for. */
    showLabel?: boolean;
    hint?: string;
    staff: Person[];
    selected?: Person[];
    errors: FormErrors;
}) {
    const [chosen, setChosen] = useState<number[]>(
        selected.map(({ id }) => id),
    );
    const [search, setSearch] = useState('');
    // The server names a problem after the item in the list, such as "staff_ids.0".
    const key = Object.keys(errors).find((name) =>
        /^staff_ids(\.|$)/.test(name),
    );

    // People who left stay on an old item until someone takes them off.
    const people = [
        ...staff,
        ...selected.filter(
            ({ id }) => !staff.some((person) => person.id === id),
        ),
    ];
    const matches = people.filter(({ name }) =>
        name.toLowerCase().includes(search.trim().toLowerCase()),
    );

    return (
        <fieldset className="min-w-0 space-y-2 sm:col-span-2">
            <legend
                className={showLabel ? 'mb-2 text-sm font-medium' : 'sr-only'}
            >
                {label}
            </legend>
            {hint && <p className="text-sm text-muted-foreground">{hint}</p>}
            {/* Sent from here, so that a search does not drop people who are out of sight. */}
            {chosen.map((id) => (
                <input key={id} type="hidden" name="staff_ids[]" value={id} />
            ))}
            <Input
                type="search"
                value={search}
                onChange={(event) => setSearch(event.target.value)}
                // Enter must not save the form.
                onKeyDown={(event) =>
                    event.key === 'Enter' && event.preventDefault()
                }
                placeholder={t('announcements.find_staff')}
                aria-label={t('announcements.find_staff')}
            />
            <ul className="max-h-56 divide-y overflow-y-auto rounded-md border border-input">
                {matches.map(({ id, name }) => (
                    <li key={id}>
                        <label className="flex min-h-11 cursor-pointer items-center gap-3 px-3 py-2 text-sm hover:bg-accent">
                            <input
                                type="checkbox"
                                checked={chosen.includes(id)}
                                onChange={() =>
                                    setChosen(
                                        chosen.includes(id)
                                            ? chosen.filter(
                                                  (other) => other !== id,
                                              )
                                            : [...chosen, id],
                                    )
                                }
                                className="size-4 shrink-0 accent-primary"
                            />
                            {name}
                        </label>
                    </li>
                ))}
                {matches.length === 0 && (
                    <li className="px-3 py-3 text-sm text-muted-foreground">
                        {t('common.none')}
                    </li>
                )}
            </ul>
            <p className="text-sm text-muted-foreground" aria-live="polite">
                {t('announcements.staff_chosen', { count: chosen.length })}
            </p>
            <InputError message={key && errors[key]} />
        </fieldset>
    );
}
