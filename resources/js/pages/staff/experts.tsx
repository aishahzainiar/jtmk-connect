import { Head, Link } from '@inertiajs/react';
import { UserRound } from 'lucide-react';
import { useRef, useState } from 'react';
import { EmptyState } from '@/components/empty-state';
import { artOf, Circuit } from '@/components/staff/expertise-art';
import { StaffAvatar } from '@/components/staff/staff-avatar';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { profile } from '@/routes/staff';

type Expert = {
    id: number;
    name: string;
    position: string | null;
    photo: string | null;
    areas: string[];
};

type Props = {
    /** The staff record of the user, if there is one. */
    mine: number | null;
    tracks: { key: string; areas: string[] }[];
    staff: Expert[];
};

const nameOf = (area: string) => t(`experts.area.${area}`);

/** One field of expertise. It shows its people when it is pressed. */
function AreaButton({
    area,
    people,
    isSelected,
    onClick,
}: {
    area: string;
    people: Expert[];
    isSelected: boolean;
    onClick: () => void;
}) {
    const { icon: Icon, background } = artOf(area);

    return (
        <button
            type="button"
            aria-pressed={isSelected}
            onClick={onClick}
            style={{ background }}
            className={cn(
                'group relative isolate flex min-h-40 cursor-pointer flex-col justify-between gap-4 overflow-hidden rounded-lg border p-4 text-left text-white outline-none focus-visible:ring-[3px] focus-visible:ring-ring',
                isSelected &&
                    'ring-[3px] ring-magenta ring-offset-2 ring-offset-background',
            )}
        >
            <Circuit />
            <Icon
                className="absolute -right-3 -bottom-3 -z-10 size-28 -rotate-12 text-white/30 transition-transform duration-300 group-hover:scale-110"
                strokeWidth={1.25}
                aria-hidden="true"
            />
            <span className="font-display text-lg leading-tight font-bold">
                {nameOf(area)}
            </span>
            <span className="flex items-center gap-3">
                <span className="flex -space-x-2.5" aria-hidden="true">
                    {people.slice(0, 4).map((person) => (
                        <StaffAvatar
                            key={person.id}
                            name={person.name}
                            photo={person.photo}
                            className="size-9 border-2 border-white"
                        />
                    ))}
                </span>
                <span className="rounded-sm bg-black/45 px-2 py-0.5 text-sm font-medium">
                    {t('experts.count', { count: people.length })}
                </span>
            </span>
        </button>
    );
}

function ExpertCard({
    person,
    selected,
}: {
    person: Expert;
    selected: string | null;
}) {
    const { background } = artOf(selected ?? person.areas[0]);

    return (
        <Link
            href={profile(person.id)}
            className="group flex h-full flex-col overflow-hidden rounded-lg border bg-card outline-none hover:border-primary focus-visible:ring-[3px] focus-visible:ring-ring"
        >
            <div
                className="relative isolate h-20 overflow-hidden"
                style={{ background }}
            >
                <Circuit />
            </div>
            <div className="flex flex-1 flex-col items-center gap-1 px-4 pb-5 text-center">
                <StaffAvatar
                    name={person.name}
                    photo={person.photo}
                    className="z-10 -mt-12 size-24 border-4 border-card text-xl"
                />
                <h3 className="mt-2 font-semibold break-words group-hover:underline">
                    {person.name}
                </h3>
                {person.position && (
                    <p className="text-sm text-muted-foreground">
                        {person.position}
                    </p>
                )}
                <ul className="mt-auto flex flex-wrap justify-center gap-1.5 pt-3">
                    {person.areas.map((area) => {
                        const { icon: Icon } = artOf(area);

                        return (
                            <li
                                key={area}
                                className={cn(
                                    'inline-flex items-center gap-1.5 rounded-sm px-2 py-1 text-sm',
                                    area === selected
                                        ? 'bg-primary text-primary-foreground'
                                        : 'bg-accent text-accent-foreground',
                                )}
                            >
                                <Icon
                                    className="size-4 shrink-0"
                                    aria-hidden="true"
                                />
                                {nameOf(area)}
                            </li>
                        );
                    })}
                </ul>
                <span className="pt-3 text-sm font-medium text-primary">
                    {t('staff_profile.open')}
                </span>
            </div>
        </Link>
    );
}

export default function StaffExperts({ mine, tracks, staff }: Props) {
    const [trackKey, setTrackKey] = useState(tracks[0].key);
    const [selected, setSelected] = useState<string | null>(null);
    const results = useRef<HTMLElement>(null);

    const track = tracks.find(({ key }) => key === trackKey) ?? tracks[0];
    const peopleIn = (areas: string[]) =>
        staff.filter((person) =>
            person.areas.some((area) => areas.includes(area)),
        );
    const shown = peopleIn(selected ? [selected] : track.areas);

    return (
        <div className="space-y-8">
            <Head title={t('nav.experts')} />

            {mine !== null && (
                <div className="flex justify-end">
                    <Button asChild variant="outline">
                        <Link href={profile(mine)}>
                            <UserRound aria-hidden="true" />
                            {t('staff_profile.mine')}
                        </Link>
                    </Button>
                </div>
            )}
            <div
                role="group"
                aria-label={t('experts.track_label')}
                className="grid gap-3 sm:grid-cols-2"
            >
                {tracks.map(({ key, areas }) => (
                    <button
                        key={key}
                        type="button"
                        aria-pressed={key === track.key}
                        onClick={() => {
                            setTrackKey(key);
                            setSelected(null);
                        }}
                        className={cn(
                            'flex min-h-16 cursor-pointer items-center justify-between gap-4 rounded-lg border px-5 py-3 text-left font-display text-lg font-bold outline-none focus-visible:ring-[3px] focus-visible:ring-ring',
                            key === track.key
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'bg-card text-navy hover:bg-accent',
                        )}
                    >
                        {t(`experts.track.${key}`)}
                        <span className="shrink-0 text-sm font-medium">
                            {t('experts.count', {
                                count: peopleIn(areas).length,
                            })}
                        </span>
                    </button>
                ))}
            </div>

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {track.areas.map((area) => (
                    <AreaButton
                        key={area}
                        area={area}
                        people={peopleIn([area])}
                        isSelected={area === selected}
                        onClick={() => {
                            // Pressing it again shows everyone of the track.
                            setSelected(area === selected ? null : area);
                            results.current?.scrollIntoView({
                                block: 'nearest',
                            });
                        }}
                    />
                ))}
            </div>

            <section
                ref={results}
                aria-live="polite"
                className="min-h-96 scroll-mt-20 space-y-4"
            >
                <h2 className="text-xl font-bold text-navy">
                    {selected
                        ? nameOf(selected)
                        : t(`experts.track.${track.key}`)}
                </h2>
                {shown.length === 0 ? (
                    <EmptyState />
                ) : (
                    <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                        {shown.map((person) => (
                            <li key={person.id}>
                                <ExpertCard
                                    person={person}
                                    selected={selected}
                                />
                            </li>
                        ))}
                    </ul>
                )}
            </section>
        </div>
    );
}

StaffExperts.layout = { title: t('nav.experts') };
