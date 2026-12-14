import {
    BellRing,
    Building2,
    Megaphone,
    PartyPopper,
    Pin,
    Presentation,
    RefreshCw,
    Trophy,
    type LucideIcon,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { formatDay, formatShortMonth } from '@/lib/dates';
import { t } from '@/lib/i18n';

const numbers = (count: number) => Array.from({ length: count }, (_, i) => i);

/** A city at night */
const skyline = (
    <g fill="white" fillOpacity="0.13">
        {[60, 110, 80, 140, 95, 125, 70].map((height, i) => (
            <rect
                key={i}
                x={130 + i * 40}
                y={200 - height}
                width="34"
                height={height}
            />
        ))}
    </g>
);

/** Speech bubbles */
const bubbles = (
    <g fill="white" fillOpacity="0.12">
        <path d="M190 24h96v52h-60l-20 20v-20h-16z" />
        <path d="M268 104h116v58h-14v22l-24-22h-78z" />
        <path d="M150 124h70v38h-42l-14 14v-14h-14z" />
    </g>
);

/** Confetti */
const confetti = (
    <g fill="white" fillOpacity="0.28">
        {numbers(34).map((i) => {
            const x = 130 + ((i * 73) % 265);
            const y = 8 + ((i * 47) % 184);

            return (
                <rect
                    key={i}
                    x={x}
                    y={y}
                    width={i % 3 === 0 ? 14 : 7}
                    height="5"
                    transform={`rotate(${(i * 41) % 180} ${x} ${y})`}
                />
            );
        })}
    </g>
);

/** The sound of a bell */
const ripples = (
    <g fill="none" stroke="white" strokeOpacity="0.2" strokeWidth="7">
        {numbers(6).map((i) => (
            <circle key={i} cx="335" cy="130" r={42 + i * 30} />
        ))}
    </g>
);

/** Warning tape */
const stripes = (
    <g fill="white" fillOpacity="0.1">
        {numbers(7).map((i) => (
            <path key={i} d={`M${200 + i * 48} 0h24l-100 200h-24z`} />
        ))}
    </g>
);

/** Stage lights */
const rays = (
    <g fill="white" fillOpacity="0.12">
        {numbers(12).map((i) => (
            <path
                key={i}
                d="M335 130l-24 -330h48z"
                transform={`rotate(${i * 30} 335 130)`}
            />
        ))}
    </g>
);

/** Arrows that move forward */
const arrows = (
    <g fill="none" stroke="white" strokeOpacity="0.17" strokeWidth="13">
        {numbers(5).map((i) => (
            <path key={i} d={`M${130 + i * 52} 20l62 80l-62 80`} />
        ))}
    </g>
);

type Cover = {
    icon: LucideIcon;
    /** Dark enough for white text. */
    background: string;
    art: ReactNode;
};

const department: Cover = {
    icon: Building2,
    background: 'linear-gradient(120deg, #260c4d, #5b21b6)',
    art: skyline,
};

const covers: Record<string, Cover> = {
    department,
    meeting: {
        icon: Presentation,
        background: 'linear-gradient(120deg, #172554, #1d4ed8)',
        art: bubbles,
    },
    activity: {
        icon: PartyPopper,
        background: 'linear-gradient(120deg, #022c22, #047857)',
        art: confetti,
    },
    reminder: {
        icon: BellRing,
        background: 'linear-gradient(120deg, #451a03, #b45309)',
        art: ripples,
    },
    instruction: {
        icon: Megaphone,
        background: 'linear-gradient(120deg, #4c0519, #be123c)',
        art: stripes,
    },
    programme: {
        icon: Trophy,
        background: 'linear-gradient(120deg, #3b0764, #a21caf)',
        art: rays,
    },
    update: {
        icon: RefreshCw,
        background: 'linear-gradient(120deg, #083344, #0e7490)',
        art: arrows,
    },
};

/** The top of a notice, drawn like a poster. Each category has its own picture and colour. */
export function NoticeCover({
    title,
    category,
    date,
    isPinned,
}: {
    title: string;
    category: string;
    date: string | null;
    isPinned: boolean;
}) {
    const { icon: Icon, background, art } = covers[category] ?? department;

    return (
        <div
            className="relative isolate flex min-h-48 flex-col justify-between gap-6 overflow-hidden p-4 text-white"
            style={{ background }}
        >
            <svg
                viewBox="0 0 400 200"
                preserveAspectRatio="xMaxYMid slice"
                className="absolute inset-0 -z-10 size-full"
                aria-hidden="true"
            >
                {art}
            </svg>
            <Icon
                className="absolute -right-3 -bottom-4 -z-10 size-32 -rotate-12 text-white/35"
                strokeWidth={1.25}
                aria-hidden="true"
            />

            <div className="flex items-start justify-between gap-3">
                <div className="flex flex-wrap gap-2 text-sm font-medium">
                    <span className="inline-flex items-center gap-1.5 rounded-sm bg-black/45 px-2 py-1">
                        <Icon className="size-4" aria-hidden="true" />
                        {t(`notices.category.${category}`)}
                    </span>
                    {isPinned && (
                        <span className="inline-flex items-center gap-1.5 rounded-sm bg-white px-2 py-1 text-navy">
                            <Pin
                                className="size-4 fill-current"
                                aria-hidden="true"
                            />
                            {t('info.pinned')}
                        </span>
                    )}
                </div>
                {date && (
                    // The full date is written below the text.
                    <div
                        className="shrink-0 rounded-sm bg-white px-3 py-1.5 text-center font-display text-navy"
                        aria-hidden="true"
                    >
                        <div className="text-2xl leading-none font-bold">
                            {formatDay(date)}
                        </div>
                        <div className="mt-0.5 text-sm leading-none font-semibold">
                            {formatShortMonth(date.slice(0, 7))}
                        </div>
                    </div>
                )}
            </div>

            <h3 className="pr-20 font-display text-xl leading-tight font-bold break-words">
                {title}
            </h3>
        </div>
    );
}
