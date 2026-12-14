import { Form } from '@inertiajs/react';
import { useState, type ComponentProps, type ReactNode } from 'react';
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
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import type { FlashToast } from '@/types';

export type FormErrors = Partial<Record<string, string>>;

/**
 * A button that opens a form above the page. It closes by itself once the form is saved.
 * Fields sit in two columns, and in one on a phone.
 */
export function FormDialog({
    label,
    title = label,
    icon,
    description,
    submitLabel = label,
    form,
    variant = 'default',
    resetOnError,
    noValidate,
    children,
}: {
    label: string;
    /** The heading of the popup, when it says more than the button. */
    title?: string;
    icon: ReactNode;
    description?: string;
    submitLabel?: string;
    form: Pick<ComponentProps<typeof Form>, 'action' | 'method'>;
    variant?: 'default' | 'outline';
    resetOnError?: string[];
    /** Show the server's messages for every field, instead of the browser's for one field at a time. */
    noValidate?: boolean;
    children: (errors: FormErrors) => ReactNode;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button type="button" variant={variant} aria-label={title}>
                    {icon}
                    {label}
                </Button>
            </DialogTrigger>
            <DialogContent
                className="max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-3xl"
                // Radix warns when there is neither a description nor this.
                {...(description ? {} : { 'aria-describedby': undefined })}
                // A click beside the form must not throw away what was typed.
                onInteractOutside={(event) => event.preventDefault()}
            >
                <DialogHeader>
                    <DialogTitle className="pr-6 leading-snug">
                        {title}
                    </DialogTitle>
                    {description && (
                        <DialogDescription>{description}</DialogDescription>
                    )}
                </DialogHeader>
                <Form
                    {...form}
                    options={{ preserveScroll: true }}
                    resetOnError={resetOnError}
                    noValidate={noValidate}
                    onSuccess={(page) => {
                        const toast = page.flash?.toast as
                            | FlashToast
                            | undefined;

                        // For example, the mail server refused an invitation.
                        if (toast?.type !== 'error') {
                            setOpen(false);
                        }
                    }}
                    className="space-y-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid items-start gap-5 sm:grid-cols-2">
                                {children(errors)}
                            </div>
                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setOpen(false)}
                                >
                                    {t('users.cancel')}
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {submitLabel}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
