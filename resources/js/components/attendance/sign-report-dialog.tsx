import { router } from '@inertiajs/react';
import { Eye, Signature } from 'lucide-react';
import { useRef, useState, type FormEvent } from 'react';
import type { FormErrors } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { SignaturePad, signatureOf } from '@/components/signature-pad';
import { RequiredMark } from '@/components/text-field';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import type { Stamp } from '@/lib/sign-pdf';
import routes from '@/routes/attendance-reports';

/** For the head of department. The browser writes the signature in the file, and the server checks who sent it. */
export function SignReportDialog({
    id,
    name,
    fingerprint,
    stamp,
}: {
    id: number;
    /** Whose report it is, and for which month. */
    name: string;
    /** Of the file that is signed. The server refuses when it was replaced. */
    fingerprint: string;
    stamp: Stamp;
}) {
    const canvas = useRef<HTMLCanvasElement>(null);
    const [open, setOpen] = useState(false);
    const [busy, setBusy] = useState(false);
    const [errors, setErrors] = useState<FormErrors>({});

    const send = async (password: string) => {
        const signature = canvas.current && (await signatureOf(canvas.current));

        if (!signature) {
            setErrors({ signature: t('attendance_reports.no_signature') });

            return;
        }

        setBusy(true);
        setErrors({});

        try {
            const [{ signPdf }, response] = await Promise.all([
                // The PDF library is large, so it is only loaded to sign.
                import('@/lib/sign-pdf'),
                fetch(routes.view.url(id)),
            ]);

            if (!response.ok) {
                throw new Error(`The report answered ${response.status}.`);
            }

            const signed = await signPdf(
                await response.arrayBuffer(),
                signature,
                stamp,
            );

            router.post(
                routes.sign.url(id),
                {
                    password,
                    fingerprint,
                    file: new File([new Uint8Array(signed)], 'laporan.pdf', {
                        type: 'application/pdf',
                    }),
                },
                {
                    forceFormData: true,
                    preserveScroll: true,
                    onError: setErrors,
                    onSuccess: () => setOpen(false),
                    onFinish: () => setBusy(false),
                },
            );
        } catch {
            setErrors({ file: t('attendance_reports.unreadable') });
            setBusy(false);
        }
    };

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                setOpen(next);
                setErrors({});
            }}
        >
            <DialogTrigger asChild>
                <Button
                    type="button"
                    aria-label={`${t('attendance_reports.sign')}: ${name}`}
                >
                    <Signature aria-hidden="true" />
                    {t('attendance_reports.sign')}
                </Button>
            </DialogTrigger>
            <DialogContent
                className="max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-2xl"
                onInteractOutside={(event) => event.preventDefault()}
            >
                <DialogHeader>
                    <DialogTitle className="pr-6 leading-snug">
                        {t('attendance_reports.sign_title', { name })}
                    </DialogTitle>
                    <DialogDescription>
                        {t('attendance_reports.sign_description')}
                    </DialogDescription>
                </DialogHeader>
                <form
                    className="space-y-5"
                    onSubmit={(event: FormEvent<HTMLFormElement>) => {
                        event.preventDefault();
                        const password = new FormData(event.currentTarget).get(
                            'password',
                        );
                        void send(typeof password === 'string' ? password : '');
                    }}
                >
                    <Button variant="outline" asChild>
                        <a
                            href={routes.view.url(id)}
                            target="_blank"
                            rel="noreferrer"
                        >
                            <Eye aria-hidden="true" />
                            {t('attendance_reports.read_first')}
                        </a>
                    </Button>
                    <div className="grid gap-2">
                        <p className="text-sm font-medium">
                            {t('attendance_reports.signature')}
                            <RequiredMark />
                        </p>
                        <SignaturePad canvas={canvas} />
                        <InputError message={errors.signature} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="password">
                            {t('account.password')}
                            <RequiredMark />
                        </Label>
                        <PasswordInput
                            id="password"
                            name="password"
                            autoComplete="current-password"
                            aria-invalid={errors.password ? true : undefined}
                        />
                        <InputError message={errors.password} />
                    </div>
                    <div role="alert">
                        <InputError
                            message={errors.file ?? errors.fingerprint}
                        />
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setOpen(false)}
                        >
                            {t('users.cancel')}
                        </Button>
                        <Button type="submit" disabled={busy}>
                            {busy && <Spinner />}
                            {t('attendance_reports.sign')}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
