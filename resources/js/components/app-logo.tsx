import { cn } from '@/lib/utils';

/** Connected people and information: three nodes joined to one centre. */
export function LogoMark({ className }: { className?: string }) {
    return (
        <svg
            viewBox="0 0 48 48"
            className={cn('size-9 shrink-0', className)}
            aria-hidden="true"
        >
            <rect width="48" height="48" rx="11" fill="#0D9488" />
            <path
                d="M24 25 24 12M24 25 13 33M24 25 35 33"
                stroke="#fff"
                strokeWidth="3"
                strokeLinecap="round"
            />
            <circle cx="24" cy="25" r="5.5" fill="#fff" />
            <circle cx="24" cy="11.5" r="4" fill="#fff" />
            <circle cx="12.5" cy="33.5" r="4" fill="#fff" />
            <circle cx="35.5" cy="33.5" r="4" fill="#fff" />
        </svg>
    );
}
