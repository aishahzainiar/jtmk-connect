import { CircleCheck, Pencil, Plus, Trash2 } from 'lucide-react';
import { ConfirmButton } from '@/components/confirm-button';
import { FormDialog } from '@/components/form-dialog';
import {
    NoticeFields,
    type NoticeDetails,
    type NoticeOptions,
} from '@/components/notices/notice-fields';
import { t } from '@/lib/i18n';
import { destroy, publish, store, update } from '@/routes/notices';

export function AddNoticeDialog({ options }: { options: NoticeOptions }) {
    return (
        <FormDialog
            label={t('notices.add')}
            icon={<Plus aria-hidden="true" />}
            description={t('notices.add_hint')}
            form={store.form()}
            noValidate
        >
            {(errors) => <NoticeFields options={options} errors={errors} />}
        </FormDialog>
    );
}

export function PublishNoticeButton({ notice }: { notice: NoticeDetails }) {
    return (
        <ConfirmButton
            label={t('notices.publish')}
            title={t('notices.publish_title', { title: notice.title })}
            description={t('notices.publish_description')}
            form={publish.form(notice.id)}
            icon={<CircleCheck aria-hidden="true" />}
        />
    );
}

export function EditNoticeDialog({
    notice,
    options,
    checkAgain,
}: {
    notice: NoticeDetails;
    options: NoticeOptions;
    /** Saving takes the notice off the board until an administrator publishes it again. */
    checkAgain: boolean;
}) {
    return (
        <FormDialog
            label={t('notices.edit')}
            title={t('notices.edit_title', { title: notice.title })}
            icon={<Pencil aria-hidden="true" />}
            description={t(
                checkAgain ? 'notices.edit_again' : 'staff.required_hint',
            )}
            submitLabel={t('account.save')}
            form={update.form(notice.id)}
            noValidate
        >
            {(errors) => (
                <NoticeFields
                    options={options}
                    errors={errors}
                    notice={notice}
                />
            )}
        </FormDialog>
    );
}

export function DeleteNoticeButton({ notice }: { notice: NoticeDetails }) {
    return (
        <ConfirmButton
            label={t('notices.delete')}
            title={t('notices.delete_title', { title: notice.title })}
            description={t('notices.delete_description')}
            form={destroy.form(notice.id)}
            variant="destructive"
            icon={<Trash2 aria-hidden="true" />}
        />
    );
}
