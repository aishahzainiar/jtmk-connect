import { Form, Head } from '@inertiajs/react';
import { CategoryLabel, ToneBadge } from '@/components/badges';
import { DataTable } from '@/components/data-table';
import InputError from '@/components/input-error';
import { Section } from '@/components/section';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Spinner } from '@/components/ui/spinner';
import { weekdays } from '@/lib/dates';
import { t } from '@/lib/i18n';
import system from '@/routes/system';

type Category = {
    name: string;
    code: string;
    kind: 'present' | 'leave' | 'movement';
    colour: string;
    is_sensitive: boolean;
    is_exclusive: boolean;
    include_in_whatsapp: boolean;
    is_active: boolean;
};

type Props = {
    settings: {
        department_name: string;
        announcement_footer: string;
        medical_leave_visibility: 'generic' | 'hidden';
        whatsapp_merge_leave: boolean;
        /** ISO weekdays: 1 is Monday and 7 is Sunday. */
        working_days: number[];
        /** Who signs attendance reports, or 0 for nobody. */
        head_staff_id: number;
    };
    staff: { id: number; name: string }[];
    categories: Category[];
};

const yesNo = (value: boolean) => t(value ? 'common.yes' : 'common.no');

function SettingsForm({ settings, staff }: Pick<Props, 'settings' | 'staff'>) {
    return (
        <Form
            {...system.update.form()}
            options={{ preserveScroll: true }}
            className="max-w-2xl space-y-6 rounded-lg border bg-card p-4 md:p-6"
        >
            {({ processing, errors }) => (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor="department_name">
                            {t('system.department_name')}
                        </Label>
                        <Input
                            id="department_name"
                            name="department_name"
                            required
                            maxLength={150}
                            defaultValue={settings.department_name}
                        />
                        <InputError message={errors.department_name} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="head_staff_id">
                            {t('system.head')}
                        </Label>
                        <NativeSelect
                            id="head_staff_id"
                            name="head_staff_id"
                            defaultValue={settings.head_staff_id || ''}
                            aria-describedby="head_staff_id_hint"
                        >
                            <option value="">{t('common.none')}</option>
                            {staff.map((person) => (
                                <option key={person.id} value={person.id}>
                                    {person.name}
                                </option>
                            ))}
                        </NativeSelect>
                        <p
                            id="head_staff_id_hint"
                            className="text-sm text-muted-foreground"
                        >
                            {t('system.head_hint')}
                        </p>
                        <InputError message={errors.head_staff_id} />
                    </div>
                    <fieldset
                        className="grid gap-2"
                        aria-describedby="working_days_hint"
                    >
                        <legend className="mb-2 text-sm font-medium">
                            {t('system.working_days')}
                        </legend>
                        <div className="flex flex-wrap gap-x-5">
                            {weekdays.map((name, index) => (
                                <label
                                    key={name}
                                    className="flex min-h-11 items-center gap-2 text-sm md:min-h-9"
                                >
                                    <input
                                        type="checkbox"
                                        name="working_days[]"
                                        value={index + 1}
                                        defaultChecked={settings.working_days.includes(
                                            index + 1,
                                        )}
                                        className="size-5 accent-primary md:size-4"
                                    />
                                    {name}
                                </label>
                            ))}
                        </div>
                        <p
                            id="working_days_hint"
                            className="text-sm text-muted-foreground"
                        >
                            {t('system.working_days_hint')}
                        </p>
                        <InputError message={errors.working_days} />
                    </fieldset>
                    <div className="grid gap-2">
                        <Label htmlFor="medical_leave_visibility">
                            {t('system.medical')}
                        </Label>
                        <NativeSelect
                            id="medical_leave_visibility"
                            name="medical_leave_visibility"
                            defaultValue={settings.medical_leave_visibility}
                        >
                            <option value="generic">
                                {t('system.medical_generic')}
                            </option>
                            <option value="hidden">
                                {t('system.medical_hidden')}
                            </option>
                        </NativeSelect>
                        <InputError message={errors.medical_leave_visibility} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="whatsapp_merge_leave">
                            {t('system.merge')}
                        </Label>
                        <NativeSelect
                            id="whatsapp_merge_leave"
                            name="whatsapp_merge_leave"
                            defaultValue={
                                settings.whatsapp_merge_leave ? '1' : '0'
                            }
                        >
                            <option value="1">{t('common.yes')}</option>
                            <option value="0">{t('common.no')}</option>
                        </NativeSelect>
                        <InputError message={errors.whatsapp_merge_leave} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="announcement_footer">
                            {t('system.announcement_footer')}
                        </Label>
                        <Input
                            id="announcement_footer"
                            name="announcement_footer"
                            required
                            maxLength={200}
                            defaultValue={settings.announcement_footer}
                        />
                        <InputError message={errors.announcement_footer} />
                    </div>
                    <Button type="submit" disabled={processing}>
                        {processing && <Spinner />}
                        {t('system.save')}
                    </Button>
                </>
            )}
        </Form>
    );
}

export default function SystemIndex({ settings, staff, categories }: Props) {
    return (
        <div className="space-y-8">
            <Head title={t('nav.system')} />
            <Section title={t('system.general')}>
                <SettingsForm settings={settings} staff={staff} />
            </Section>
            <Section title={t('system.categories')}>
                <DataTable
                    caption={t('system.categories')}
                    rows={categories}
                    columns={[
                        {
                            header: t('common.name'),
                            primary: true,
                            cell: (row) => (
                                <span className="font-medium">
                                    <CategoryLabel category={row} />
                                </span>
                            ),
                        },
                        { header: t('system.code'), cell: (row) => row.code },
                        {
                            header: t('system.kind_label'),
                            cell: (row) => t(`system.kind.${row.kind}`),
                        },
                        {
                            header: t('system.sensitive'),
                            cell: (row) => yesNo(row.is_sensitive),
                        },
                        {
                            header: t('system.exclusive'),
                            cell: (row) => yesNo(row.is_exclusive),
                        },
                        {
                            header: t('system.whatsapp'),
                            cell: (row) => yesNo(row.include_in_whatsapp),
                        },
                        {
                            header: t('common.status'),
                            cell: (row) => (
                                <ToneBadge
                                    tone={row.is_active ? 'good' : 'neutral'}
                                >
                                    {t(
                                        row.is_active
                                            ? 'users.active'
                                            : 'users.inactive',
                                    )}
                                </ToneBadge>
                            ),
                        },
                    ]}
                />
            </Section>
        </div>
    );
}

SystemIndex.layout = { title: t('nav.system') };
