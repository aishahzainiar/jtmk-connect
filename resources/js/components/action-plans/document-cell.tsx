import { router } from '@inertiajs/react';
import { BadgeCheck, Paperclip, Undo2, Upload } from 'lucide-react';
import { ToneBadge, type Tone } from '@/components/badges';
import { ConfirmButton } from '@/components/confirm-button';
import { FormDialog } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import { TextAreaField } from '@/components/text-area-field';
import { RequiredMark } from '@/components/text-field';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDateTime } from '@/lib/dates';
import { t } from '@/lib/i18n';
import routes from '@/routes/action-plans/documents';
import type { ActionPlan, PlanDocument } from '@/types/action-plans';

const tones: Record<string, Tone> = {
    missing: 'neutral',
    submitted: 'warning',
    verified: 'good',
    returned: 'danger',
};

function UploadButton({
    plan,
    document,
    isTask,
}: {
    plan: ActionPlan;
    document: PlanDocument;
    isTask: boolean;
}) {
    const title = `${t(`action_plans.send_${document.kind}`)}: ${plan.title}`;

    return (
        <FormDialog
            label={t(document.file ? 'info.replace_file' : 'action_plans.send')}
            title={title}
            icon={<Upload aria-hidden="true" />}
            submitLabel={t('action_plans.send')}
            variant={isTask ? 'default' : 'outline'}
            form={routes.store.form([plan.id, document.kind])}
            noValidate
        >
            {(errors) => (
                <div className="grid gap-2 sm:col-span-2">
                    <Label htmlFor="file">
                        {t('info.file')}
                        <RequiredMark />
                    </Label>
                    <Input
                        id="file"
                        name="file"
                        type="file"
                        accept=".pdf,.doc,.docx"
                        aria-invalid={errors.file ? true : undefined}
                        aria-describedby="file_hint"
                    />
                    <p id="file_hint" className="text-sm text-muted-foreground">
                        {t('action_plans.file_hint')}
                    </p>
                    <InputError message={errors.file} />
                </div>
            )}
        </FormDialog>
    );
}

function ReviewButtons({
    plan,
    document,
}: {
    plan: ActionPlan;
    document: PlanDocument;
}) {
    const { kind, file } = document;

    if (!file || file.status === 'returned') {
        return null;
    }

    const name = `${t(`action_plans.kind.${kind}`)}, ${plan.title}`;
    const version = <input type="hidden" name="version" value={file.version} />;

    return (
        <>
            {file.status === 'submitted' && (
                <ConfirmButton
                    label={t('attendance.verify')}
                    title={t('action_plans.verify_title', { name })}
                    description={t('action_plans.verify_description')}
                    form={routes.verify.form([plan.id, kind])}
                    icon={<BadgeCheck aria-hidden="true" />}
                >
                    {version}
                </ConfirmButton>
            )}
            <FormDialog
                label={t('action_plans.return')}
                title={t('action_plans.return_title', { name })}
                description={t('action_plans.return_description')}
                icon={<Undo2 aria-hidden="true" />}
                variant="outline"
                form={routes.sendBack.form([plan.id, kind])}
                noValidate
            >
                {(errors) => (
                    <>
                        {version}
                        <TextAreaField
                            name="return_note"
                            label={t('action_plans.reason')}
                            maxLength={500}
                            required
                            errors={errors}
                        />
                        <InputError message={errors.version} />
                    </>
                )}
            </FormDialog>
        </>
    );
}

/** The proposal or the report of a program: where it is now, and what this user can do with it. */
export function DocumentCell({
    plan,
    document,
    isManager,
}: {
    plan: ActionPlan;
    document: PlanDocument;
    isManager: boolean;
}) {
    const { kind, file, is_needed, has_hardcopy } = document;

    const status = file?.status ?? 'missing';

    return (
        <div className="space-y-2">
            <ToneBadge tone={tones[status]}>
                {t(`action_plans.document.${status}`)}
            </ToneBadge>
            {file && (
                <div className="text-sm">
                    <a
                        href={routes.show.url([plan.id, kind])}
                        {...(file.opens
                            ? { target: '_blank', rel: 'noreferrer' }
                            : { download: true })}
                        className="inline-flex items-start gap-1.5 text-primary underline-offset-4 hover:underline"
                    >
                        <Paperclip
                            className="mt-0.5 size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span className="min-w-0 break-all">
                            {file.name} ({file.size})
                        </span>
                    </a>
                    <p className="text-muted-foreground">
                        {[file.uploaded_by, formatDateTime(file.uploaded_at)]
                            .filter(Boolean)
                            .join(', ')}
                    </p>
                    {file.return_note && (
                        <p className="break-words text-rose-800">
                            {t('action_plans.reason')}: {file.return_note}
                        </p>
                    )}
                </div>
            )}
            {isManager ? (
                <label className="flex min-h-11 w-fit cursor-pointer items-center gap-2 text-sm md:min-h-0">
                    <input
                        type="checkbox"
                        checked={has_hardcopy}
                        onChange={({ target }) =>
                            router.patch(
                                routes.hardcopy.url([plan.id, kind]),
                                { received: target.checked },
                                { preserveScroll: true },
                            )
                        }
                        aria-label={`${t('action_plans.hardcopy')}: ${t(`action_plans.kind.${kind}`)}, ${plan.title}`}
                        className="size-4 accent-primary"
                    />
                    {t('action_plans.hardcopy')}
                </label>
            ) : (
                <p className="text-sm text-muted-foreground">
                    {t(
                        has_hardcopy
                            ? 'action_plans.hardcopy'
                            : 'action_plans.no_hardcopy',
                    )}
                </p>
            )}
            <div className="flex flex-wrap gap-2">
                {plan.can_respond && is_needed && status !== 'verified' && (
                    <UploadButton
                        plan={plan}
                        document={document}
                        // For a Super Admin, verifying comes first.
                        isTask={!isManager && plan.tasks.includes(kind)}
                    />
                )}
                {isManager && <ReviewButtons plan={plan} document={document} />}
            </div>
        </div>
    );
}
