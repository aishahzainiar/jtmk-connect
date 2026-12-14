import { MessageCircle, MessageSquarePlus, Pencil, Trash2 } from 'lucide-react';
import {
    AnnouncementFields,
    type AnnouncementDetails,
    type AnnouncementOptions,
} from '@/components/announcements/announcement-fields';
import { ConfirmButton } from '@/components/confirm-button';
import { FormDialog } from '@/components/form-dialog';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { destroy, store, update } from '@/routes/announcements';

export function AddAnnouncementDialog({
    options,
}: {
    options: AnnouncementOptions;
}) {
    return (
        <FormDialog
            label={t('announcements.add')}
            icon={<MessageSquarePlus aria-hidden="true" />}
            description={t('staff.required_hint')}
            form={store.form()}
            noValidate
        >
            {(errors) => (
                <AnnouncementFields options={options} errors={errors} />
            )}
        </FormDialog>
    );
}

/** Types that are named before the title, so that nobody misses them in a busy group. */
const PREFIXED = ['important', 'reminder', 'instruction'];

/**
 * The title in bold, the text, who must act, and links to the files.
 * WhatsApp prints text between * in bold.
 */
function whatsAppText({
    title,
    type,
    body,
    action_for: actionFor,
    staff,
    files,
}: AnnouncementDetails): string {
    const heading = PREFIXED.includes(type)
        ? `${t(`announcements.whatsapp_prefix.${type}`)}: ${title}`
        : title;

    const parts = [`*${heading.replaceAll('*', '').trim()}*`, body.trim()];

    if (actionFor !== 'none') {
        const label = `*${t('announcements.action_for_label')}:*`;
        parts.push(
            actionFor === 'all'
                ? `${label} ${t('announcements.action_for.all')}`
                : [
                      label,
                      ...staff.map(({ name }, i) => `${i + 1}. ${name}`),
                  ].join('\n'),
        );
    }

    if (files.length > 0) {
        parts.push(
            [
                `*${t('announcements.attachments')}:*`,
                ...files.map(({ name, url }) => `${name}\n${url}`),
            ].join('\n'),
        );
    }

    return parts.join('\n\n');
}

/** Opens WhatsApp with the text filled in. The user chooses the group and presses send there. */
export function WhatsAppButton({
    announcement,
}: {
    announcement: AnnouncementDetails;
}) {
    return (
        <Button className="bg-[#0f7a43] text-white hover:bg-[#0b6135]" asChild>
            <a
                href={`https://wa.me/?text=${encodeURIComponent(whatsAppText(announcement))}`}
                target="_blank"
                rel="noreferrer"
                aria-label={t('announcements.whatsapp_title', {
                    title: announcement.title,
                })}
            >
                <MessageCircle aria-hidden="true" />
                {t('announcements.whatsapp')}
            </a>
        </Button>
    );
}

export function EditAnnouncementDialog({
    options,
    announcement,
}: {
    options: AnnouncementOptions;
    announcement: AnnouncementDetails;
}) {
    return (
        <FormDialog
            label={t('announcements.edit')}
            title={t('announcements.edit_title', { title: announcement.title })}
            icon={<Pencil aria-hidden="true" />}
            description={t('staff.required_hint')}
            submitLabel={t('account.save')}
            form={update.form(announcement.id)}
            noValidate
        >
            {(errors) => (
                <AnnouncementFields
                    options={options}
                    errors={errors}
                    announcement={announcement}
                />
            )}
        </FormDialog>
    );
}

export function DeleteAnnouncementButton({
    announcement,
}: {
    announcement: AnnouncementDetails;
}) {
    return (
        <ConfirmButton
            label={t('announcements.delete')}
            title={t('announcements.delete_title', {
                title: announcement.title,
            })}
            description={t('announcements.delete_description')}
            form={destroy.form(announcement.id)}
            variant="destructive"
            icon={<Trash2 aria-hidden="true" />}
        />
    );
}
