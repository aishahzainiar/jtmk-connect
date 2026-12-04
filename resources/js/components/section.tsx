import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export function Section({
    title,
    action,
    className,
    children,
}: {
    title: string;
    action?: ReactNode;
    className?: string;
    children: ReactNode;
}) {
    return (
        <section className={cn('min-w-0 space-y-3', className)}>
            <div className="flex min-h-9 items-center justify-between gap-3">
                <h2 className="font-semibold text-navy">{title}</h2>
                {action}
            </div>
            {children}
        </section>
    );
}
