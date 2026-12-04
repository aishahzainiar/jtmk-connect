import { Lock } from 'lucide-react';
import type { ReactNode } from 'react';
import { Badge } from '@/components/ui/badge';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { AttendanceStatus, Category, Visibility } from '@/types';

const tones = {
    neutral: 'border-slate-300 bg-slate-50 text-slate-700',
    good: 'border-green-300 bg-green-50 text-green-800',
    warning: 'border-amber-300 bg-amber-50 text-amber-900',
    danger: 'border-red-300 bg-red-50 text-red-800',
};

export type Tone = keyof typeof tones;

export function ToneBadge({
    tone = 'neutral',
    children,
}: {
    tone?: Tone;
    children: ReactNode;
}) {
    return (
        <Badge variant="outline" className={cn(tones[tone])}>
            {children}
        </Badge>
    );
}

/** The name carries the meaning. The dot only helps when scanning. */
export function CategoryLabel({
    category,
}: {
    category: Pick<Category, 'name' | 'colour'>;
}) {
    return (
        <span className="inline-flex items-center gap-2">
            <span
                className="size-2.5 shrink-0 rounded-full"
                style={{ backgroundColor: category.colour }}
                aria-hidden="true"
            />
            {category.name}
        </span>
    );
}

export function AttendanceStatusBadge({
    status,
}: {
    status: AttendanceStatus;
}) {
    const tone = {
        confirmed: 'good',
        pending: 'warning',
        cancelled: 'neutral',
    } as const;

    return (
        <ToneBadge tone={tone[status]}>
            {t(`attendance.status.${status}`)}
        </ToneBadge>
    );
}

/** Nothing is shown for items that every staff member can open. */
export function VisibilityBadge({ visibility }: { visibility: Visibility }) {
    return visibility === 'all_staff' ? null : (
        <ToneBadge>
            <Lock aria-hidden="true" />
            {t(`visibility.${visibility}`)}
        </ToneBadge>
    );
}
