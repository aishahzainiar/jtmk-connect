import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Slide = { src: string; alt: string };

/** Pictures side by side, one at a time. Swipe on a phone, or use the arrows and dots. */
export function ImageSlider({ slides }: { slides: Slide[] }) {
    const track = useRef<HTMLUListElement>(null);
    const [current, setCurrent] = useState(0);

    function show(index: number) {
        const list = track.current;

        // After the last picture comes the first one again.
        list?.scrollTo({
            left: ((index + slides.length) % slides.length) * list.clientWidth,
        });
    }

    return (
        <section
            aria-label={t('slider.label')}
            className="relative overflow-hidden rounded-lg border bg-card lg:flex lg:min-h-96"
        >
            <ul
                ref={track}
                tabIndex={0}
                aria-label={t('slider.label')}
                onScroll={({ currentTarget }) =>
                    setCurrent(
                        Math.round(
                            currentTarget.scrollLeft /
                                currentTarget.clientWidth,
                        ),
                    )
                }
                className="flex w-full snap-x snap-mandatory [scrollbar-width:none] overflow-x-auto outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:ring-inset motion-safe:scroll-smooth"
            >
                {slides.map(({ src, alt }, index) => (
                    <li
                        key={src}
                        className="relative w-full shrink-0 snap-center"
                    >
                        <img
                            src={src}
                            alt={alt}
                            loading={index === 0 ? 'eager' : 'lazy'}
                            className="aspect-video w-full object-cover lg:absolute lg:inset-0 lg:aspect-auto lg:h-full"
                        />
                    </li>
                ))}
            </ul>
            <Button
                type="button"
                variant="outline"
                size="icon"
                aria-label={t('slider.previous')}
                onClick={() => show(current - 1)}
                className="absolute top-1/2 left-3 -translate-y-1/2 rounded-full"
            >
                <ChevronLeft />
            </Button>
            <Button
                type="button"
                variant="outline"
                size="icon"
                aria-label={t('slider.next')}
                onClick={() => show(current + 1)}
                className="absolute top-1/2 right-3 -translate-y-1/2 rounded-full"
            >
                <ChevronRight />
            </Button>
            <div className="absolute inset-x-0 bottom-1 flex justify-center">
                {slides.map(({ src }, index) => (
                    <button
                        key={src}
                        type="button"
                        aria-label={t('slider.go', {
                            number: index + 1,
                            total: slides.length,
                        })}
                        aria-current={index === current}
                        onClick={() => show(index)}
                        className="group p-2 outline-none"
                    >
                        <span
                            className={cn(
                                'block h-2 rounded-full bg-white shadow-sm ring-1 ring-black/20 group-focus-visible:ring-[3px] group-focus-visible:ring-ring',
                                index === current ? 'w-6' : 'w-2 opacity-70',
                            )}
                        />
                    </button>
                ))}
            </div>
        </section>
    );
}
