import { useEffect, useState, type ChangeEvent } from 'react';
import type { FormErrors } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import { StaffAvatar } from '@/components/staff/staff-avatar';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { t } from '@/lib/i18n';

const SIZE = 400;

/** Cuts out the middle of a picture. Photos from a phone are far too large to send as they are. */
async function shrink(file: File): Promise<File> {
    const image = await createImageBitmap(file);
    const side = Math.min(image.width, image.height);
    const canvas = document.createElement('canvas');
    canvas.width = SIZE;
    canvas.height = SIZE;
    const context = canvas.getContext('2d');

    if (!context) {
        throw new Error('This browser cannot draw pictures.');
    }

    // JPEG has no transparency, so the background becomes white.
    context.fillStyle = '#ffffff';
    context.fillRect(0, 0, SIZE, SIZE);
    context.imageSmoothingQuality = 'high';
    context.drawImage(
        image,
        (image.width - side) / 2,
        (image.height - side) / 2,
        side,
        side,
        0,
        0,
        SIZE,
        SIZE,
    );
    image.close();

    const blob = await new Promise<Blob | null>((resolve) =>
        canvas.toBlob(resolve, 'image/jpeg', 0.9),
    );

    if (!blob) {
        throw new Error('The picture could not be saved.');
    }

    return new File([blob], 'photo.jpg', { type: 'image/jpeg' });
}

/** Choose a new photo, or remove the one that is there. Nothing changes until the form is saved. */
export function PhotoField({
    name,
    photo,
    errors,
}: {
    /** Whose photo it is. */
    name: string;
    photo: string | null;
    errors: FormErrors;
}) {
    const [chosen, setChosen] = useState<string | null>(null);
    const [removed, setRemoved] = useState(false);
    const [unreadable, setUnreadable] = useState(false);

    useEffect(
        () => () => {
            if (chosen) {
                URL.revokeObjectURL(chosen);
            }
        },
        [chosen],
    );

    async function choose({
        currentTarget: input,
    }: ChangeEvent<HTMLInputElement>) {
        const file = input.files?.[0];
        setUnreadable(false);
        setChosen(null);

        if (!file) {
            return;
        }

        try {
            const small = await shrink(file);
            const files = new DataTransfer();
            files.items.add(small);
            input.files = files.files;
            setChosen(URL.createObjectURL(small));
            setRemoved(false);
        } catch {
            input.value = '';
            setUnreadable(true);
        }
    }

    const message = unreadable ? t('staff.invalid.photo') : errors.photo;

    return (
        <div className="flex flex-wrap items-center gap-4 sm:col-span-2">
            <StaffAvatar
                name={name}
                photo={chosen ?? (removed ? null : photo)}
                className="size-20"
            />
            <div className="grid min-w-0 flex-1 gap-2">
                <Label htmlFor="photo">{t('staff.photo')}</Label>
                <Input
                    id="photo"
                    name="photo"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    onChange={choose}
                    aria-invalid={message ? true : undefined}
                    aria-describedby="photo-hint"
                />
                <p id="photo-hint" className="text-sm text-muted-foreground">
                    {t('staff.photo_hint')}
                </p>
                <InputError message={message} />
            </div>
            {photo && !chosen && (
                <Button
                    type="button"
                    variant="outline"
                    onClick={() => setRemoved(!removed)}
                >
                    {t(removed ? 'staff.keep_photo' : 'staff.remove_photo')}
                </Button>
            )}
            {removed && !chosen && (
                <input type="hidden" name="remove_photo" value="1" />
            )}
        </div>
    );
}
