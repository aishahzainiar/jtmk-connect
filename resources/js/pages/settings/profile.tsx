import { Form, Head, usePage } from '@inertiajs/react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { t } from '@/lib/i18n';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Auth } from '@/types';

type PageProps = {
    auth: Auth;
    whatsapp: { enabled: boolean; phone: string | null };
};

export default function Profile() {
    const { auth, whatsapp } = usePage<PageProps>().props;

    return (
        <>
            <Head title={t('account.profile_settings')} />

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('account.profile')}
                    description={t('account.profile_description')}
                />

                <Form
                    {...ProfileController.update.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">
                                    {t('account.name')}
                                </Label>

                                <Input
                                    id="name"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.name}
                                    name="name"
                                    required
                                    autoComplete="name"
                                    placeholder={t('account.full_name')}
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.name}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">
                                    {t('account.email')}
                                </Label>

                                <Input
                                    id="email"
                                    type="email"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.email}
                                    name="email"
                                    required
                                    autoComplete="username"
                                    placeholder={t('account.email')}
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.email}
                                />
                            </div>

                            <div className="grid gap-1">
                                <input
                                    type="hidden"
                                    name="whatsapp_notifications"
                                    value="0"
                                />
                                <label className="flex min-h-11 items-center gap-2 text-sm font-medium md:min-h-9">
                                    <input
                                        type="checkbox"
                                        name="whatsapp_notifications"
                                        value="1"
                                        defaultChecked={whatsapp.enabled}
                                        aria-describedby="whatsapp_notifications_hint"
                                        className="size-5 accent-primary md:size-4"
                                    />
                                    {t('account.whatsapp_notifications')}
                                </label>
                                <p
                                    id="whatsapp_notifications_hint"
                                    className="text-sm text-muted-foreground"
                                >
                                    {whatsapp.phone
                                        ? t(
                                              'account.whatsapp_notifications_hint',
                                              { phone: whatsapp.phone },
                                          )
                                        : t('account.whatsapp_no_phone')}
                                </p>
                                <InputError
                                    message={errors.whatsapp_notifications}
                                />
                            </div>

                            <div className="flex items-center gap-4">
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    data-test="update-profile-button"
                                >
                                    {t('account.save')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

Profile.layout = { title: t('account.profile_settings') };
