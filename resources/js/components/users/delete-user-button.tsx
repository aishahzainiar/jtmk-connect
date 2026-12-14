import { Trash2 } from 'lucide-react';
import { ConfirmButton } from '@/components/confirm-button';
import { t } from '@/lib/i18n';
import { destroy } from '@/routes/users';

export function DeleteUserButton({
    user,
}: {
    user: { id: number; name: string };
}) {
    return (
        <ConfirmButton
            label={t('users.delete')}
            title={t('users.delete_title', { name: user.name })}
            description={t('users.delete_description')}
            form={destroy.form(user.id)}
            variant="destructive"
            icon={<Trash2 aria-hidden="true" />}
        />
    );
}
