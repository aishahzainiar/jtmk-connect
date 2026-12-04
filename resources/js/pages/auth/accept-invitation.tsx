import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { login } from '@/routes';
import type { Role } from '@/types';

type Props = {
    /** Null when the link is wrong, used, cancelled or expired. */
    invitation: {
        email: string;
        role: Role;
        name: string | null;
        url: string;
    } | null;
    passwordRules: string;
};

export default function AcceptInvitation({ invitation, passwordRules }: Props) {
    if (invitation === null) {
        return (
            <div className="space-y-6 text-center">
                <Head title={t('account.invitation_title')} />
                <p className="text-sm">{t('account.invitation_invalid')}</p>
                <TextLink href={login()}>{t('account.login')}</TextLink>
            </div>
        );
    }

    return (
        <>
            <Head title={t('account.invitation_title')} />
            <Form
                action={invitation.url}
                method="post"
                resetOnError={['password', 'password_confirmation']}
                className="grid gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <p className="text-sm">
                            {t('account.invitation_role', {
                                role: t(`roles.${invitation.role}`),
                            })}
                        </p>
                        <div className="grid gap-2">
                            <Label htmlFor="email">
                                {t('account.email_short')}
                            </Label>
                            <Input
                                id="email"
                                type="email"
                                autoComplete="username"
                                value={invitation.email}
                                readOnly
                            />
                            <InputError message={errors.email} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="name">
                                {t('account.full_name')}
                            </Label>
                            <Input
                                id="name"
                                name="name"
                                autoComplete="name"
                                required
                                maxLength={255}
                                defaultValue={invitation.name ?? ''}
                            />
                            <InputError message={errors.name} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="password">
                                {t('account.password')}
                            </Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                autoComplete="new-password"
                                required
                                passwordrules={passwordRules}
                            />
                            <InputError message={errors.password} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="password_confirmation">
                                {t('account.confirm_password')}
                            </Label>
                            <PasswordInput
                                id="password_confirmation"
                                name="password_confirmation"
                                autoComplete="new-password"
                                required
                                passwordrules={passwordRules}
                            />
                        </div>
                        <Button
                            type="submit"
                            className="w-full"
                            disabled={processing}
                        >
                            {processing && <Spinner />}
                            {t('account.invitation_button')}
                        </Button>
                    </>
                )}
            </Form>
        </>
    );
}

AcceptInvitation.layout = {
    title: t('account.invitation_title'),
    description: t('account.invitation_description'),
};
