import { Trash2 } from 'lucide-react';
import { ConfirmButton } from '@/components/confirm-button';
import { t } from '@/lib/i18n';
import { destroy } from '@/routes/staff';

export function DeleteStaffButton({
    staff,
}: {
    staff: { id: number; full_name: string };
}) {
    return (
        <ConfirmButton
            label={t('staff.delete')}
            title={t('staff.delete_title', { name: staff.full_name })}
            description={t('staff.delete_description')}
            form={destroy.form(staff.id)}
            variant="destructive"
            icon={<Trash2 aria-hidden="true" />}
        />
    );
}
