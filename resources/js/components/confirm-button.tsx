import { Form } from '@inertiajs/react';
import { useState, type ComponentProps, type ReactNode } from 'react';
import InputError from '@/components/input-error';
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

/** Asks before sending a form. Server errors are shown in the dialog, which stays open. */
export function ConfirmButton({
    label,
    title,
    description,
    form,
    variant = 'outline',
    icon,
    disabled = false,
    children,
}: {
    label: string;
    title: string;
    description: string;
    form: Pick<ComponentProps<typeof Form>, 'action' | 'method'>;
    variant?: 'outline' | 'destructive';
    /** For a button on every row of a table: an icon, and the title as its name for screen readers. */
    icon?: ReactNode;
    disabled?: boolean;
    /** Hidden inputs to send. */
    children?: ReactNode;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button
                    type="button"
                    variant={variant}
                    disabled={disabled}
                    aria-label={icon ? title : undefined}
                >
                    {icon}
                    {label}
                </Button>
            </DialogTrigger>
            <DialogContent>
                <Form
                    {...form}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="space-y-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <DialogHeader>
                                <DialogTitle className="pr-6 leading-snug">
                                    {title}
                                </DialogTitle>
                                <DialogDescription>
                                    {description}
                                </DialogDescription>
                            </DialogHeader>
                            {children}
                            <div role="alert">
                                <InputError
                                    message={Object.values(errors)[0]}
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
                                <Button
                                    type="submit"
                                    variant={
                                        variant === 'destructive'
                                            ? 'destructive'
                                            : 'default'
                                    }
                                    disabled={processing}
                                >
                                    {processing && <Spinner />}
                                    {label}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
