import { useState } from 'react';
import { ChoiceField } from '@/components/choice-field';
import type { FormErrors } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import { TextAreaField } from '@/components/text-area-field';
import { RequiredMark, TextField } from '@/components/text-field';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { t } from '@/lib/i18n';

type Person = { id: number; name: string };

export type AnnouncementFile = {
    id: number;
    name: string;
    size: string;
    /** Complete, so that it also works in a message. */
    url: string;
};

export type AnnouncementDetails = {
    id: number;
    title: string;
    type: string;
    date: string;
    body: string;
    action_for: string;
    /** Only when action_for is "selected". */
    staff: Person[];
    files: AnnouncementFile[];
};

export type AnnouncementOptions = {
    types: string[];
    /** The first date of a new announcement. */
    today: string;
    action_for: string[];
    staff: Person[];
    extensions: string[];
    max_files: number;
    max_kilobytes: number;
};

/** The server names a problem after the item in the list, such as "files.0". */
function errorOf(errors: FormErrors, field: string): string | undefined {
    const key = Object.keys(errors).find(
        (name) => name === field || name.startsWith(`${field}.`),
    );

    return key && errors[key];
}

function ActionFields({
    options,
    errors,
    announcement,
}: {
    options: AnnouncementOptions;
    errors: FormErrors;
    announcement?: AnnouncementDetails;
}) {
    const [actionFor, setActionFor] = useState(
        announcement?.action_for ?? 'none',
    );
    const [chosen, setChosen] = useState<number[]>(
        announcement?.staff.map(({ id }) => id) ?? [],
    );
    const [search, setSearch] = useState('');
    const error = errorOf(errors, 'staff_ids');

    // People who left stay on an old announcement until someone takes them off.
    const people = [
        ...options.staff,
        ...(announcement?.staff ?? []).filter(
            ({ id }) => !options.staff.some((person) => person.id === id),
        ),
    ];
    const matches = people.filter(({ name }) =>
        name.toLowerCase().includes(search.trim().toLowerCase()),
    );

    return (
        <>
            <div className="grid gap-2 sm:col-span-2">
                <Label htmlFor="action_for">
                    {t('announcements.action_for_label')}
                    <RequiredMark />
                </Label>
                <NativeSelect
                    id="action_for"
                    name="action_for"
                    value={actionFor}
                    onChange={(event) => setActionFor(event.target.value)}
                    aria-invalid={errors.action_for ? true : undefined}
                >
                    {options.action_for.map((value) => (
                        <option key={value} value={value}>
                            {t(`announcements.action_for.${value}`)}
                        </option>
                    ))}
                </NativeSelect>
                <InputError message={errors.action_for} />
            </div>

            {actionFor === 'selected' && (
                <fieldset className="min-w-0 space-y-2 sm:col-span-2">
                    <legend className="sr-only">
                        {t('announcements.action_staff')}
                    </legend>
                    {/* Sent from here, so that a search does not drop people who are out of sight. */}
                    {chosen.map((id) => (
                        <input
                            key={id}
                            type="hidden"
                            name="staff_ids[]"
                            value={id}
                        />
                    ))}
                    <Input
                        type="search"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        // Enter must not save the announcement.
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
                                                          (other) =>
                                                              other !== id,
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
                    <p
                        className="text-sm text-muted-foreground"
                        aria-live="polite"
                    >
                        {t('announcements.staff_chosen', {
                            count: chosen.length,
                        })}
                    </p>
                    <InputError message={error} />
                </fieldset>
            )}
        </>
    );
}

function FilesField({
    options,
    errors,
    current,
}: {
    options: AnnouncementOptions;
    errors: FormErrors;
    current: AnnouncementFile[];
}) {
    const [problem, setProblem] = useState<string | null>(null);
    const message = problem ?? errorOf(errors, 'files');

    return (
        <div className="grid gap-2 sm:col-span-2">
            {current.length > 0 && (
                <fieldset className="mb-2 min-w-0">
                    <legend className="mb-2 text-sm font-medium">
                        {t('announcements.current_files')}
                    </legend>
                    <ul className="divide-y rounded-md border border-input text-sm">
                        {current.map((file) => (
                            <li
                                key={file.id}
                                className="flex min-h-11 items-center justify-between gap-3 px-3 py-2"
                            >
                                <span className="min-w-0 break-words">
                                    {file.name}
                                </span>
                                <label className="flex shrink-0 cursor-pointer items-center gap-2 text-danger">
                                    <input
                                        type="checkbox"
                                        name="remove_files[]"
                                        value={file.id}
                                        aria-label={`${t('announcements.remove_file')}: ${file.name}`}
                                        className="size-4 accent-destructive"
                                    />
                                    {t('announcements.remove_file')}
                                </label>
                            </li>
                        ))}
                    </ul>
                </fieldset>
            )}
            <Label htmlFor="files">{t('announcements.files')}</Label>
            <Input
                id="files"
                name="files[]"
                type="file"
                multiple
                accept={options.extensions.map((type) => `.${type}`).join(',')}
                onChange={({ currentTarget: input }) => {
                    const files = [...(input.files ?? [])];
                    const bytes = files.reduce(
                        (total, { size }) => total + size,
                        0,
                    );
                    const refused =
                        files.length > options.max_files
                            ? t('announcements.files_count')
                            : bytes > options.max_kilobytes * 1024
                              ? t('announcements.files_size')
                              : null;
                    setProblem(refused);

                    if (refused) {
                        input.value = '';
                    }
                }}
                aria-invalid={message ? true : undefined}
                aria-describedby="files-hint"
            />
            <p id="files-hint" className="text-sm text-muted-foreground">
                {t('announcements.files_hint')}
            </p>
            <InputError message={message} />
        </div>
    );
}

export function AnnouncementFields({
    options,
    errors,
    announcement,
}: {
    options: AnnouncementOptions;
    errors: FormErrors;
    announcement?: AnnouncementDetails;
}) {
    return (
        <>
            <div className="sm:col-span-2">
                <TextField
                    name="title"
                    label={t('announcements.title')}
                    errors={errors}
                    required
                    defaultValue={announcement?.title}
                />
            </div>
            <ChoiceField
                name="type"
                label={t('announcements.type_label')}
                values={options.types}
                labels="announcements.type"
                selected={announcement?.type ?? 'general'}
                errors={errors}
            />
            <TextField
                name="announcement_date"
                type="date"
                label={t('common.date')}
                errors={errors}
                required
                defaultValue={announcement?.date ?? options.today}
            />
            <TextAreaField
                name="body"
                label={t('announcements.body')}
                rows={7}
                maxLength={5000}
                required
                defaultValue={announcement?.body}
                errors={errors}
            />
            <FilesField
                options={options}
                errors={errors}
                current={announcement?.files ?? []}
            />
            <ActionFields
                options={options}
                errors={errors}
                announcement={announcement}
            />
        </>
    );
}
