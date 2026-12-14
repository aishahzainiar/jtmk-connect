import { cn } from '@/lib/utils';

/** Connected people in a hexagon that breaks up into pixels. The drawing is public/favicon.svg. */
export function LogoMark({ className }: { className?: string }) {
    return (
        <img
            src="/favicon.svg"
            alt=""
            width={36}
            height={36}
            className={cn('size-9 shrink-0', className)}
        />
    );
}
