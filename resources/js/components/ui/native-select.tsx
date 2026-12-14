import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

/** The browser's own list, which is easiest to use on a phone. */
export function NativeSelect({
    className,
    ...props
}: ComponentProps<'select'>) {
    return (
        <select
            className={cn(
                'h-11 w-full rounded-md border border-input bg-card px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 md:h-9 md:text-sm',
                className,
            )}
            {...props}
        />
    );
}
