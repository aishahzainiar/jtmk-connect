import { DoorOpen, Pause, Rotate3d, type LucideIcon } from 'lucide-react';
import { lazy, Suspense, useState } from 'react';
import {
    EditRoomDialog,
    RoomDetails,
    type Room,
    type Supervisors,
} from '@/components/facilities/room-details';
import { Section } from '@/components/section';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { facilities, type FacilityKey } from '@/lib/facilities/list';
import type { View } from '@/lib/facilities/stage';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

// The 3D library is large, so it is only loaded when somebody opens a room.
const RoomView = lazy(() => import('@/components/facilities/room-view'));

const NIGHT =
    'bg-[radial-gradient(ellipse_at_50%_40%,#6a3cb8,#2b1458_55%,#140a2b)]';

const GRID = 'grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4';
const CARD = 'flex min-w-0 flex-col overflow-hidden rounded-lg border bg-card';
// The card has the border and the round corners. The ring is inside, or the card would cut it off.
const PICTURE =
    'aspect-[16/11] w-full rounded-none border-0 focus-visible:ring-inset';

const pictureOf = (room: FacilityKey) => `/images/facilities/${room}.webp`;
const nameOf = (room: FacilityKey) => t(`facilities.${room}`);

/** Opens a room in 3D. */
function RoomButton({
    room,
    name = nameOf(room),
    onClick,
    isCurrent,
    className,
}: {
    room: FacilityKey;
    /** When it is one of several rooms of the same kind. */
    name?: string;
    onClick: () => void;
    isCurrent?: boolean;
    className?: string;
}) {
    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <button
                    type="button"
                    onClick={onClick}
                    aria-label={name}
                    aria-pressed={isCurrent}
                    className={cn(
                        'group relative cursor-pointer overflow-hidden rounded-lg border outline-none focus-visible:ring-[3px] focus-visible:ring-ring',
                        NIGHT,
                        className,
                    )}
                >
                    <img
                        src={pictureOf(room)}
                        alt=""
                        loading="lazy"
                        width={720}
                        height={495}
                        className="size-full object-contain transition-transform duration-300 group-hover:scale-110 group-focus-visible:scale-110"
                    />
                </button>
            </TooltipTrigger>
            <TooltipContent>{name}</TooltipContent>
        </Tooltip>
    );
}

function IconButton({
    icon: Icon,
    label,
    isOn,
    onClick,
}: {
    icon: LucideIcon;
    label: string;
    isOn?: boolean;
    onClick: () => void;
}) {
    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <button
                    type="button"
                    onClick={onClick}
                    aria-label={label}
                    aria-pressed={isOn}
                    className={cn(
                        'flex size-12 cursor-pointer items-center justify-center rounded-full border border-white/40 text-white outline-none focus-visible:ring-[3px] focus-visible:ring-white',
                        isOn
                            ? 'bg-magenta hover:bg-magenta/85'
                            : 'bg-black/55 hover:bg-black/75',
                    )}
                >
                    <Icon className="size-6" aria-hidden="true" />
                </button>
            </TooltipTrigger>
            <TooltipContent side="right">{label}</TooltipContent>
        </Tooltip>
    );
}

/** The places that have no details of their own. */
const others = facilities.filter((key) => key !== 'lab' && key !== 'lecture');

/** The places of the department. Each picture opens a room in 3D. */
export function FacilitiesPanel({
    rooms,
    staff,
}: {
    rooms: Room[];
    staff: Supervisors | null;
}) {
    const [name, setName] = useState('');
    const [room, setRoom] = useState<FacilityKey>('lab');
    const [isOpen, setIsOpen] = useState(false);
    const [view, setView] = useState<View>('outside');
    const [isTurning, setIsTurning] = useState(true);

    const show = (next: FacilityKey, title = nameOf(next)) => {
        setRoom(next);
        setName(title);
        setView('outside');
        setIsTurning(true);
        setIsOpen(true);
    };

    return (
        <>
            <div className="space-y-8">
                {(['lab', 'lecture'] as const).map((type) => {
                    const ofType = rooms.filter((item) => item.type === type);

                    return (
                        <Section
                            key={type}
                            title={`${nameOf(type)} (${ofType.length})`}
                        >
                            <ul className={GRID}>
                                {ofType.map((item) => (
                                    <li key={item.id} className={CARD}>
                                        <RoomButton
                                            room={type}
                                            name={item.name}
                                            onClick={() =>
                                                show(type, item.name)
                                            }
                                            className={PICTURE}
                                        />
                                        <div className="flex flex-1 flex-col justify-between gap-3 p-4">
                                            <h3 className="font-semibold break-words">
                                                {item.name}
                                            </h3>
                                            <div className="flex flex-wrap gap-2">
                                                <RoomDetails
                                                    room={item}
                                                    picture={pictureOf(type)}
                                                    background={NIGHT}
                                                />
                                                {staff && (
                                                    <EditRoomDialog
                                                        room={item}
                                                        staff={staff}
                                                    />
                                                )}
                                            </div>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        </Section>
                    );
                })}
                <Section title={t('facilities.others')}>
                    <ul className={GRID}>
                        {others.map((key) => (
                            <li key={key} className={CARD}>
                                <RoomButton
                                    room={key}
                                    onClick={() => show(key)}
                                    className={PICTURE}
                                />
                                <h3 className="p-4 font-semibold break-words">
                                    {nameOf(key)}
                                </h3>
                            </li>
                        ))}
                    </ul>
                </Section>
            </div>

            <Dialog open={isOpen} onOpenChange={setIsOpen}>
                <DialogContent
                    aria-describedby={undefined}
                    className={cn(
                        'flex h-[calc(100dvh-2rem)] flex-col gap-0 overflow-hidden p-0 sm:max-w-[min(80rem,calc(100%-2rem))]',
                        '[&>button:last-child]:flex [&>button:last-child]:size-11 [&>button:last-child]:items-center [&>button:last-child]:justify-center [&>button:last-child]:rounded-full [&>button:last-child]:bg-black/55 [&>button:last-child]:text-white [&>button:last-child]:opacity-100',
                        NIGHT,
                    )}
                >
                    <DialogTitle className="sr-only">{name}</DialogTitle>
                    <div className="relative min-h-0 flex-1">
                        <Suspense
                            fallback={
                                <img
                                    src={pictureOf(room)}
                                    alt=""
                                    className="absolute inset-0 size-full animate-pulse object-contain"
                                />
                            }
                        >
                            <RoomView
                                // A new room starts from the beginning.
                                key={room}
                                room={room}
                                view={view}
                                isTurning={isTurning}
                                label={name}
                                picture={pictureOf(room)}
                            />
                        </Suspense>
                        <div className="absolute top-4 left-4 flex flex-col gap-3">
                            <IconButton
                                icon={DoorOpen}
                                label={t('facilities.go_inside')}
                                isOn={view === 'inside'}
                                onClick={() =>
                                    setView(
                                        view === 'inside'
                                            ? 'outside'
                                            : 'inside',
                                    )
                                }
                            />
                            <IconButton
                                icon={isTurning ? Pause : Rotate3d}
                                label={t(
                                    isTurning
                                        ? 'facilities.stop_turning'
                                        : 'facilities.turn',
                                )}
                                onClick={() => setIsTurning(!isTurning)}
                            />
                        </div>
                    </div>
                    <div className="flex shrink-0 gap-2 overflow-x-auto bg-black/40 p-3 sm:justify-center">
                        {facilities.map((key) => (
                            <RoomButton
                                key={key}
                                room={key}
                                isCurrent={key === room}
                                onClick={() => show(key)}
                                className={cn(
                                    'h-16 w-24 shrink-0 border-white/30 focus-visible:ring-white md:h-20 md:w-30',
                                    key === room &&
                                        'ring-2 ring-sidebar-primary',
                                )}
                            />
                        ))}
                    </div>
                </DialogContent>
            </Dialog>
        </>
    );
}
