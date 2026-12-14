import { useState } from 'react';
import { CheckboxField } from '@/components/checkbox-field';
import { ChoiceField } from '@/components/choice-field';
import type { FormErrors } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import { TextAreaField } from '@/components/text-area-field';
import { RequiredMark, TextField } from '@/components/text-field';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { t } from '@/lib/i18n';
import type { Visibility } from '@/types';

export type InfoOptions = {
    categories: { id: number; name: string; slug: string }[];
    visibilities: Visibility[];
    /** What may be uploaded, without the dot. */
    extensions: string[];
    max_kilobytes: number;
};

type Item = { id: number; info_category_id: number; visibility: Visibility };

export type Article = Item & {
    title: string;
    body: string;
    is_pinned: boolean;
};

export type DocumentItem = Item & {
    title: string;
    description: string | null;
    original_name: string;
    is_important: boolean;
};

export type ContactItem = Item & {
    name: string;
    phone: string | null;
    extension: string | null;
    email: string | null;
};

type FieldsProps<T> = { options: InfoOptions; errors: FormErrors; item?: T };

/** The category, and who may see the item. */
function CommonFields({
    options,
    errors,
    item,
    category,
}: FieldsProps<Item> & {
    /** The category of a new item. */
    category: string;
}) {
    const suggested = options.categories.find(({ slug }) => slug === category);

    return (
        <>
            <div className="grid gap-2">
                <Label htmlFor="info_category_id">
                    {t('common.category')}
                    <RequiredMark />
                </Label>
                <NativeSelect
                    id="info_category_id"
                    name="info_category_id"
                    required
                    defaultValue={item?.info_category_id ?? suggested?.id}
                    aria-invalid={errors.info_category_id ? true : undefined}
                >
                    {options.categories.map(({ id, name }) => (
                        <option key={id} value={id}>
                            {name}
                        </option>
                    ))}
                </NativeSelect>
                <InputError message={errors.info_category_id} />
            </div>
            <ChoiceField
                name="visibility"
                label={t('calendar.visibility')}
                values={options.visibilities}
                labels="visibility"
                selected={item?.visibility}
                errors={errors}
            />
        </>
    );
}

export function ArticleFields({ options, errors, item }: FieldsProps<Article>) {
    return (
        <>
            <div className="sm:col-span-2">
                <TextField
                    name="title"
                    label={t('info.title')}
                    errors={errors}
                    required
                    defaultValue={item?.title}
                />
            </div>
            <TextAreaField
                name="body"
                label={t('info.body')}
                rows={10}
                maxLength={20000}
                required
                defaultValue={item?.body}
                errors={errors}
            />
            <CommonFields
                options={options}
                errors={errors}
                item={item}
                category="maklumat-jabatan"
            />
            <CheckboxField
                name="is_pinned"
                label={t('info.pin')}
                defaultChecked={item?.is_pinned}
            />
        </>
    );
}

function FileField({
    options,
    errors,
    current,
}: {
    options: InfoOptions;
    errors: FormErrors;
    /** The name of the file that is there already. */
    current?: string;
}) {
    const [tooLarge, setTooLarge] = useState(false);
    const message = tooLarge ? t('info.file_size') : errors.file;

    return (
        <div className="grid gap-2 sm:col-span-2">
            <Label htmlFor="file">
                {t(current ? 'info.replace_file' : 'info.file')}
                {!current && <RequiredMark />}
            </Label>
            <Input
                id="file"
                name="file"
                type="file"
                accept={options.extensions.map((type) => `.${type}`).join(',')}
                onChange={({ currentTarget: input }) => {
                    const size = input.files?.[0]?.size ?? 0;
                    const refused = size > options.max_kilobytes * 1024;
                    setTooLarge(refused);

                    if (refused) {
                        input.value = '';
                    }
                }}
                aria-invalid={message ? true : undefined}
                aria-describedby="file-hint"
            />
            <p
                id="file-hint"
                className="text-sm break-words text-muted-foreground"
            >
                {current && `${t('info.current_file', { name: current })} `}
                {t('info.file_hint')}
            </p>
            <InputError message={message} />
        </div>
    );
}

export function DocumentFields({
    options,
    errors,
    item,
}: FieldsProps<DocumentItem>) {
    return (
        <>
            <div className="sm:col-span-2">
                <TextField
                    name="title"
                    label={t('info.title')}
                    errors={errors}
                    required
                    defaultValue={item?.title}
                />
            </div>
            <FileField
                options={options}
                errors={errors}
                current={item?.original_name}
            />
            <TextAreaField
                name="description"
                label={t('info.description')}
                maxLength={2000}
                defaultValue={item?.description ?? undefined}
                errors={errors}
            />
            <CommonFields
                options={options}
                errors={errors}
                item={item}
                category="dokumen-dan-borang"
            />
            <CheckboxField
                name="is_important"
                label={t('info.mark_important')}
                defaultChecked={item?.is_important}
            />
        </>
    );
}

export function ContactFields({
    options,
    errors,
    item,
}: FieldsProps<ContactItem>) {
    return (
        <>
            <div className="sm:col-span-2">
                <TextField
                    name="name"
                    label={t('common.name')}
                    errors={errors}
                    required
                    defaultValue={item?.name}
                />
            </div>
            <TextField
                name="phone"
                type="tel"
                label={t('info.phone')}
                errors={errors}
                maxLength={30}
                defaultValue={item?.phone ?? undefined}
            />
            <TextField
                name="extension"
                inputMode="numeric"
                label={t('info.extension_number')}
                errors={errors}
                maxLength={10}
                defaultValue={item?.extension ?? undefined}
            />
            <div className="sm:col-span-2">
                <TextField
                    name="email"
                    type="email"
                    label={t('account.email_short')}
                    errors={errors}
                    defaultValue={item?.email ?? undefined}
                />
            </div>
            <CommonFields
                options={options}
                errors={errors}
                item={item}
                category="hubungan-penting"
            />
        </>
    );
}
