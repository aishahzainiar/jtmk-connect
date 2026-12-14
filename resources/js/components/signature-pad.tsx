import { Eraser, ImageUp } from 'lucide-react';
import { useRef, useState, type PointerEvent, type RefObject } from 'react';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';

const WIDTH = 900;
const HEIGHT = 300;
const INK = '#14206b';

/** The part of the canvas that was drawn on, or null when it is empty. */
export async function signatureOf(
    canvas: HTMLCanvasElement,
): Promise<ArrayBuffer | null> {
    const { data } = canvas
        .getContext('2d')!
        .getImageData(0, 0, canvas.width, canvas.height);
    let [left, top, right, bottom] = [canvas.width, canvas.height, -1, -1];

    for (let y = 0; y < canvas.height; y++) {
        for (let x = 0; x < canvas.width; x++) {
            if (data[(y * canvas.width + x) * 4 + 3] > 0) {
                left = Math.min(left, x);
                right = Math.max(right, x);
                top = Math.min(top, y);
                bottom = Math.max(bottom, y);
            }
        }
    }

    // A single tap is not a signature.
    if (right - left < 20) {
        return null;
    }

    const part = document.createElement('canvas');
    part.width = right - left + 1;
    part.height = bottom - top + 1;
    part.getContext('2d')!.drawImage(canvas, -left, -top);
    const blob = await new Promise<Blob | null>((resolve) =>
        part.toBlob(resolve, 'image/png'),
    );

    return blob?.arrayBuffer() ?? null;
}

/** Draws with a mouse, finger or pen. A picture of a signature can be used instead. */
export function SignaturePad({
    canvas,
}: {
    canvas: RefObject<HTMLCanvasElement | null>;
}) {
    const picker = useRef<HTMLInputElement>(null);
    const last = useRef<[number, number] | null>(null);
    const [hasFailed, setHasFailed] = useState(false);

    const pointOf = ({
        clientX,
        clientY,
        currentTarget,
    }: PointerEvent<HTMLCanvasElement>): [number, number] => {
        const box = currentTarget.getBoundingClientRect();

        return [
            ((clientX - box.left) / box.width) * WIDTH,
            ((clientY - box.top) / box.height) * HEIGHT,
        ];
    };

    const clear = () => {
        setHasFailed(false);
        canvas.current?.getContext('2d')?.clearRect(0, 0, WIDTH, HEIGHT);
    };

    const usePicture = async (file: File) => {
        const context = canvas.current?.getContext('2d');

        if (!context) {
            return;
        }

        clear();

        try {
            const picture = await createImageBitmap(file);
            const scale = Math.min(
                WIDTH / picture.width,
                HEIGHT / picture.height,
            );
            const [width, height] = [
                picture.width * scale,
                picture.height * scale,
            ];
            context.drawImage(
                picture,
                (WIDTH - width) / 2,
                (HEIGHT - height) / 2,
                width,
                height,
            );

            // White paper becomes transparent, so it does not cover the report.
            const pixels = context.getImageData(0, 0, WIDTH, HEIGHT);
            for (let i = 0; i < pixels.data.length; i += 4) {
                if (
                    Math.min(
                        pixels.data[i],
                        pixels.data[i + 1],
                        pixels.data[i + 2],
                    ) > 170
                ) {
                    pixels.data[i + 3] = 0;
                }
            }
            context.putImageData(pixels, 0, 0);
        } catch {
            setHasFailed(true);
        }
    };

    return (
        <div className="space-y-2">
            <canvas
                ref={canvas}
                width={WIDTH}
                height={HEIGHT}
                role="img"
                aria-label={t('attendance_reports.pad')}
                className="aspect-[3/1] w-full cursor-crosshair touch-none rounded-md border border-dashed border-input bg-white"
                onPointerDown={(event) => {
                    event.currentTarget.setPointerCapture(event.pointerId);
                    last.current = pointOf(event);
                }}
                onPointerMove={(event) => {
                    const context = event.currentTarget.getContext('2d');

                    if (!last.current || !context) {
                        return;
                    }

                    const next = pointOf(event);
                    context.strokeStyle = INK;
                    context.lineWidth = 6;
                    context.lineCap = 'round';
                    context.beginPath();
                    context.moveTo(...last.current);
                    context.lineTo(...next);
                    context.stroke();
                    last.current = next;
                }}
                onPointerUp={() => {
                    last.current = null;
                }}
                onPointerCancel={() => {
                    last.current = null;
                }}
            />
            <div className="flex flex-wrap gap-2">
                <Button type="button" variant="outline" onClick={clear}>
                    <Eraser aria-hidden="true" />
                    {t('attendance_reports.clear')}
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    onClick={() => picker.current?.click()}
                >
                    <ImageUp aria-hidden="true" />
                    {t('attendance_reports.use_picture')}
                </Button>
                <input
                    ref={picker}
                    type="file"
                    accept="image/png,image/jpeg,image/webp"
                    className="hidden"
                    onChange={({ currentTarget }) => {
                        const file = currentTarget.files?.[0];
                        // The same picture can then be chosen again.
                        currentTarget.value = '';

                        if (file) {
                            void usePicture(file);
                        }
                    }}
                />
            </div>
            {hasFailed && (
                <p role="alert" className="text-sm text-danger">
                    {t('attendance_reports.picture_failed')}
                </p>
            )}
        </div>
    );
}
