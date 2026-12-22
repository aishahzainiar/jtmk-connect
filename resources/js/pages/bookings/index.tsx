import { Form, Head, Link, router } from '@inertiajs/react';
import {
    Check,
    ChevronLeft,
    ChevronRight,
    Pencil,
    Plus,
    Trash2,
    UserCheck,
    Undo2,
    X,
} from 'lucide-react';
import { useState } from 'react';
import { ConfirmButton } from '@/components/confirm-button';
import { type FormErrors } from '@/components/form-dialog';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { RequiredMark, TextField } from '@/components/text-field';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Spinner } from '@/components/ui/spinner';
import { formatDate, formatLongDate } from '@/lib/dates';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import bookings from '@/routes/bookings';

type Room = { id: number; name: string; type: 'lab' | 'lecture' | 'meeting' };

type Booking = {
    id: number;
    date: string;
    start_hour: number;
    end_hour: number;
    purpose: string;
    status: 'pending' | 'approved';
    requester: string | null;
    is_mine: boolean;
    can: { update: boolean; approve: boolean; delete: boolean };
};

type Props = {
    rooms: Room[];
    /** The room whose timetable is shown. Null when there are no rooms. */
    room: number | null;
    /** The Monday of the week shown. */
    week: string;
    today: string;
    /** The working days of the week. */
    days: string[];
    hours: { opens: number; closes: number };
    bookings: Booking[];
    /** Applications in every room. Empty for people who cannot approve. */
    waiting: (Booking & { room: string; room_id: number })[];
    can: { manage: boolean; decide: boolean };
    /** Null for everyone but a Super Admin. */
    approvers: {
        chosen: number[];
        users: { id: number; name: string }[];
    } | null;
};

/** What the form opens with. */
type Draft = {
    booking?: Booking;
    room: number;
    date: string;
    start: number;
    end: number;
};

const time = (hour: number) => `${String(hour).padStart(2, '0')}:00`;
const span = (booking: Pick<Booking, 'start_hour' | 'end_hour'>) =>
    `${time(booking.start_hour)}–${time(booking.end_hour)}`;

function shiftWeek(week: string, days: number): string {
    const date = new Date(`${week}T00:00:00`);
    date.setDate(date.getDate() + days);

    return [
        date.getFullYear(),
        String(date.getMonth() + 1).padStart(2, '0'),
        String(date.getDate()).padStart(2, '0'),
    ].join('-');
}

function StatusBadge({ status }: { status: Booking['status'] }) {
    return (
        <span
            className={cn(
                'inline-flex rounded-full px-2 py-0.5 text-xs font-semibold',
                status === 'approved'
                    ? 'bg-emerald-100 text-emerald-800'
                    : 'bg-amber-100 text-amber-900',
            )}
        >
            {t(`bookings.status.${status}`)}
        </span>
    );
}

function RoomOptions({ rooms }: { rooms: Room[] }) {
    return (['lab', 'lecture', 'meeting'] as const).map((type) => {
        const ofType = rooms.filter((room) => room.type === type);

        return (
            ofType.length > 0 && (
                <optgroup key={type} label={t(`bookings.type.${type}`)}>
                    {ofType.map((room) => (
                        <option key={room.id} value={room.id}>
                            {room.name}
                        </option>
                    ))}
                </optgroup>
            )
        );
    });
}

function HourSelect({
    name,
    label,
    from,
    to,
    defaultValue,
    errors,
}: {
    name: string;
    label: string;
    from: number;
    to: number;
    defaultValue: number;
    errors: FormErrors;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={name}>
                {label}
                <RequiredMark />
            </Label>
            <NativeSelect
                id={name}
                name={name}
                required
                defaultValue={defaultValue}
                aria-invalid={errors[name] ? true : undefined}
            >
                {Array.from({ length: to - from + 1 }, (_, i) => from + i).map(
                    (hour) => (
                        <option key={hour} value={hour}>
                            {time(hour)}
                        </option>
                    ),
                )}
            </NativeSelect>
            <InputError message={errors[name]} />
        </div>
    );
}

/** Applies for a slot, adds a booking, or changes one. */
function BookingForm({
    draft,
    rooms,
    hours,
    today,
    canManage,
    onClose,
}: {
    draft: Draft;
    rooms: Room[];
    hours: Props['hours'];
    today: string;
    canManage: boolean;
    onClose: () => void;
}) {
    const title = draft.booking
        ? t('bookings.edit')
        : t(canManage ? 'bookings.add' : 'bookings.apply');

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent
                className="max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-2xl"
                onInteractOutside={(event) => event.preventDefault()}
            >
                <DialogHeader>
                    <DialogTitle className="pr-6 leading-snug">
                        {title}
                    </DialogTitle>
                    <DialogDescription>
                        {t(
                            canManage
                                ? 'bookings.add_hint'
                                : 'bookings.apply_hint',
                        )}
                    </DialogDescription>
                </DialogHeader>
                <Form
                    {...(draft.booking
                        ? bookings.update.form(draft.booking.id)
                        : bookings.store.form())}
                    options={{ preserveScroll: true }}
                    noValidate
                    onSuccess={onClose}
                    className="space-y-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid items-start gap-5 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="room_id">
                                        {t('bookings.room')}
                                        <RequiredMark />
                                    </Label>
                                    <NativeSelect
                                        id="room_id"
                                        name="room_id"
                                        required
                                        defaultValue={draft.room}
                                        aria-invalid={
                                            errors.room_id ? true : undefined
                                        }
                                    >
                                        <RoomOptions rooms={rooms} />
                                    </NativeSelect>
                                    <InputError message={errors.room_id} />
                                </div>
                                <TextField
                                    name="date"
                                    type="date"
                                    label={t('bookings.date')}
                                    errors={errors}
                                    required
                                    min={canManage ? undefined : today}
                                    defaultValue={draft.date}
                                />
                                <HourSelect
                                    name="start_hour"
                                    label={t('bookings.start')}
                                    from={hours.opens}
                                    to={hours.closes - 1}
                                    defaultValue={draft.start}
                                    errors={errors}
                                />
                                <HourSelect
                                    name="end_hour"
                                    label={t('bookings.end')}
                                    from={hours.opens + 1}
                                    to={hours.closes}
                                    defaultValue={draft.end}
                                    errors={errors}
                                />
                                <div className="sm:col-span-2">
                                    <TextField
                                        name="purpose"
                                        label={t('bookings.purpose')}
                                        hint={t('bookings.purpose_hint')}
                                        errors={errors}
                                        required
                                        defaultValue={draft.booking?.purpose}
                                    />
                                </div>
                            </div>
                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={onClose}
                                >
                                    {t('users.cancel')}
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {draft.booking ? t('bookings.save') : title}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

/** Approve, refuse, withdraw or delete, as this user may. */
function BookingActions({
    booking,
    onEdit,
}: {
    booking: Booking;
    onEdit?: () => void;
}) {
    const isPending = booking.status === 'pending';
    const removal =
        isPending && booking.is_mine
            ? {
                  label: t('bookings.withdraw'),
                  text: 'bookings.withdraw_confirm',
                  icon: <Undo2 aria-hidden="true" />,
              }
            : isPending
              ? {
                    label: t('bookings.refuse'),
                    text: 'bookings.refuse_confirm',
                    icon: <X aria-hidden="true" />,
                }
              : {
                    label: t('bookings.delete'),
                    text: 'bookings.delete_confirm',
                    icon: <Trash2 aria-hidden="true" />,
                };

    return (
        <div className="flex flex-wrap gap-2">
            {booking.can.approve && (
                <ConfirmButton
                    label={t('bookings.approve')}
                    title={t('bookings.approve')}
                    description={`${booking.purpose} (${formatDate(booking.date)}, ${span(booking)})`}
                    form={bookings.approve.form(booking.id)}
                    icon={<Check aria-hidden="true" />}
                />
            )}
            {booking.can.update && onEdit && (
                <Button type="button" variant="outline" onClick={onEdit}>
                    <Pencil aria-hidden="true" />
                    {t('bookings.edit')}
                </Button>
            )}
            {booking.can.delete && (
                <ConfirmButton
                    label={removal.label}
                    title={removal.label}
                    description={t(removal.text)}
                    form={bookings.destroy.form(booking.id)}
                    variant="destructive"
                    icon={removal.icon}
                />
            )}
        </div>
    );
}

/** Who uses the room, and what this user can do about it. */
function BookingDetails({
    booking,
    roomName,
    onEdit,
    onClose,
}: {
    booking: Booking;
    roomName: string;
    onEdit: () => void;
    onClose: () => void;
}) {
    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle className="pr-6 leading-snug break-words">
                        {booking.purpose}
                    </DialogTitle>
                    <DialogDescription>
                        {roomName}, {formatLongDate(booking.date)},{' '}
                        {span(booking)}
                    </DialogDescription>
                </DialogHeader>
                <div className="flex flex-wrap items-center gap-2 text-sm">
                    <StatusBadge status={booking.status} />
                    {booking.requester && (
                        <span className="text-muted-foreground">
                            {booking.is_mine
                                ? t('bookings.mine')
                                : t('bookings.by', { name: booking.requester })}
                        </span>
                    )}
                </div>
                <BookingActions booking={booking} onEdit={onEdit} />
            </DialogContent>
        </Dialog>
    );
}

function Approvers({
    approvers,
}: {
    approvers: NonNullable<Props['approvers']>;
}) {
    const [open, setOpen] = useState(false);

    return (
        <>
            <Button
                type="button"
                variant="outline"
                onClick={() => setOpen(true)}
            >
                <UserCheck aria-hidden="true" />
                {t('bookings.approvers')}
            </Button>
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>{t('bookings.approvers')}</DialogTitle>
                        <DialogDescription>
                            {t('bookings.approvers_hint')}
                        </DialogDescription>
                    </DialogHeader>
                    <Form
                        {...bookings.approvers.form()}
                        options={{ preserveScroll: true }}
                        onSuccess={() => setOpen(false)}
                        className="space-y-5"
                    >
                        {({ processing, errors }) => (
                            <>
                                {approvers.users.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        {t('bookings.approvers_none')}
                                    </p>
                                ) : (
                                    <fieldset className="grid gap-1 sm:grid-cols-2">
                                        <legend className="sr-only">
                                            {t('bookings.approvers')}
                                        </legend>
                                        {approvers.users.map((user) => (
                                            <label
                                                key={user.id}
                                                className="flex min-h-11 items-center gap-2 text-sm md:min-h-9"
                                            >
                                                <input
                                                    type="checkbox"
                                                    name="users[]"
                                                    value={user.id}
                                                    defaultChecked={approvers.chosen.includes(
                                                        user.id,
                                                    )}
                                                    className="size-5 accent-primary md:size-4"
                                                />
                                                {user.name}
                                            </label>
                                        ))}
                                    </fieldset>
                                )}
                                <InputError
                                    message={Object.values(errors)[0]}
                                />
                                <DialogFooter>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => setOpen(false)}
                                    >
                                        {t('users.cancel')}
                                    </Button>
                                    <Button type="submit" disabled={processing}>
                                        {processing && <Spinner />}
                                        {t('bookings.save')}
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>
        </>
    );
}

export default function Bookings({
    rooms,
    room,
    week,
    today,
    days,
    hours,
    bookings: list,
    waiting,
    can,
    approvers,
}: Props) {
    const [draft, setDraft] = useState<Draft | null>(null);
    // By id, so the dialog shows the latest state and closes once the booking is gone.
    const [shownId, setShownId] = useState<number | null>(null);
    const shown = list.find(({ id }) => id === shownId);
    const current = rooms.find(({ id }) => id === room);
    const slots = Array.from(
        { length: hours.closes - hours.opens },
        (_, i) => hours.opens + i,
    );
    const nowHour = new Date().getHours();

    const go = (query: { room?: number; week?: string }) =>
        router.get(
            bookings.index.url({ query: { room, week, ...query } }),
            {},
            { preserveScroll: true, preserveState: true },
        );

    const at = (date: string, hour: number) =>
        list.find(
            (booking) =>
                booking.date === date &&
                booking.start_hour <= hour &&
                booking.end_hour > hour,
        );

    // Today's hours that have begun cannot be applied for.
    const isPast = (date: string, hour: number) =>
        date < today || (date === today && hour <= nowHour);

    const edit = (booking: Booking) => {
        setShownId(null);
        setDraft({
            booking,
            room: room ?? rooms[0].id,
            date: booking.date,
            start: booking.start_hour,
            end: booking.end_hour,
        });
    };

    return (
        <>
            <Head title={t('bookings.title')} />
            <div className="space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={t('bookings.title')}
                        description={t('bookings.description')}
                    />
                    {current && (
                        <div className="flex flex-wrap gap-2">
                            {approvers && <Approvers approvers={approvers} />}
                            <Button
                                type="button"
                                onClick={() =>
                                    setDraft({
                                        room: current.id,
                                        date: today,
                                        start: hours.opens,
                                        end: hours.opens + 1,
                                    })
                                }
                            >
                                <Plus aria-hidden="true" />
                                {t(
                                    can.manage
                                        ? 'bookings.add'
                                        : 'bookings.apply',
                                )}
                            </Button>
                        </div>
                    )}
                </div>

                {can.decide && (
                    <section className="space-y-3 rounded-lg border bg-card p-4">
                        <h2 className="font-semibold text-navy">
                            {t('bookings.waiting', { count: waiting.length })}
                        </h2>
                        {waiting.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                {t('bookings.waiting_none')}
                            </p>
                        ) : (
                            <ul className="divide-y">
                                {waiting.map((booking) => (
                                    <li
                                        key={booking.id}
                                        className="flex flex-wrap items-center justify-between gap-3 py-3"
                                    >
                                        <div className="min-w-0 text-sm">
                                            <p className="font-semibold break-words">
                                                {booking.purpose}
                                            </p>
                                            <p className="text-muted-foreground">
                                                {booking.room},{' '}
                                                {formatLongDate(booking.date)},{' '}
                                                {span(booking)}
                                                {booking.requester &&
                                                    ` · ${t('bookings.by', { name: booking.requester })}`}
                                            </p>
                                            <Link
                                                href={bookings.index.url({
                                                    query: {
                                                        room: booking.room_id,
                                                        week: booking.date,
                                                    },
                                                })}
                                                preserveScroll
                                                className="text-primary underline-offset-4 hover:underline"
                                            >
                                                {t('bookings.open')}
                                            </Link>
                                        </div>
                                        <BookingActions booking={booking} />
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                )}

                {!current ? (
                    <p className="text-muted-foreground">
                        {t('bookings.no_rooms')}
                    </p>
                ) : (
                    <>
                        <div className="flex flex-wrap items-end gap-3">
                            <div className="grid min-w-56 flex-1 gap-2 sm:max-w-xs">
                                <Label htmlFor="room">
                                    {t('bookings.room')}
                                </Label>
                                <NativeSelect
                                    id="room"
                                    value={current.id}
                                    onChange={(event) =>
                                        go({ room: Number(event.target.value) })
                                    }
                                >
                                    <RoomOptions rooms={rooms} />
                                </NativeSelect>
                            </div>
                            <div
                                className="flex items-center gap-2"
                                role="group"
                                aria-label={t('bookings.week')}
                            >
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="icon"
                                    aria-label={t('bookings.previous')}
                                    onClick={() =>
                                        go({ week: shiftWeek(week, -7) })
                                    }
                                >
                                    <ChevronLeft aria-hidden="true" />
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => go({ week: today })}
                                >
                                    {t('bookings.this_week')}
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="icon"
                                    aria-label={t('bookings.next')}
                                    onClick={() =>
                                        go({ week: shiftWeek(week, 7) })
                                    }
                                >
                                    <ChevronRight aria-hidden="true" />
                                </Button>
                            </div>
                            <p className="pb-2 text-sm font-medium">
                                {formatDate(week)} –{' '}
                                {formatDate(shiftWeek(week, 6))}
                            </p>
                        </div>

                        {days.length === 0 ? (
                            <p className="text-muted-foreground">
                                {t('bookings.no_days')}
                            </p>
                        ) : (
                            <div className="overflow-x-auto rounded-lg border bg-card">
                                <table className="w-full min-w-[640px] table-fixed border-collapse text-sm">
                                    <caption className="sr-only">
                                        {current.name}
                                    </caption>
                                    <thead>
                                        <tr className="bg-muted/50">
                                            <th
                                                scope="col"
                                                className="w-24 border-b px-2 py-2 text-left font-semibold"
                                            >
                                                {t('bookings.time')}
                                            </th>
                                            {days.map((day) => (
                                                <th
                                                    key={day}
                                                    scope="col"
                                                    className={cn(
                                                        'border-b border-l px-2 py-2 text-left font-semibold',
                                                        day === today &&
                                                            'bg-primary/10 text-primary',
                                                    )}
                                                >
                                                    {
                                                        formatLongDate(
                                                            day,
                                                        ).split(',')[0]
                                                    }
                                                    <span className="block text-xs font-normal text-muted-foreground">
                                                        {formatDate(day)}
                                                    </span>
                                                </th>
                                            ))}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {slots.map((hour) => (
                                            <tr key={hour}>
                                                <th
                                                    scope="row"
                                                    className="h-14 border-b px-2 text-left align-top font-medium whitespace-nowrap tabular-nums"
                                                >
                                                    {time(hour)}
                                                    <span className="block text-xs font-normal text-muted-foreground">
                                                        {time(hour + 1)}
                                                    </span>
                                                </th>
                                                {days.map((day) => {
                                                    const booking = at(
                                                        day,
                                                        hour,
                                                    );

                                                    // The booking's first hour holds it; the rest are covered.
                                                    if (
                                                        booking &&
                                                        booking.start_hour !==
                                                            hour
                                                    ) {
                                                        return null;
                                                    }

                                                    if (booking) {
                                                        const rows =
                                                            Math.min(
                                                                booking.end_hour,
                                                                hours.closes,
                                                            ) -
                                                            Math.max(
                                                                booking.start_hour,
                                                                hours.opens,
                                                            );

                                                        return (
                                                            <td
                                                                key={day}
                                                                rowSpan={rows}
                                                                className="border-b border-l p-1 align-top"
                                                            >
                                                                <button
                                                                    type="button"
                                                                    onClick={() =>
                                                                        setShownId(
                                                                            booking.id,
                                                                        )
                                                                    }
                                                                    className={cn(
                                                                        'flex h-full w-full flex-col items-start gap-1 rounded-md border-l-4 p-2 text-left outline-none focus-visible:ring-2 focus-visible:ring-ring',
                                                                        booking.status ===
                                                                            'approved'
                                                                            ? 'border-primary bg-primary/10 hover:bg-primary/15'
                                                                            : 'border-amber-500 bg-amber-50 hover:bg-amber-100',
                                                                    )}
                                                                    style={{
                                                                        minHeight: `${rows * 3.5 - 0.5}rem`,
                                                                    }}
                                                                >
                                                                    <span className="text-xs font-medium text-muted-foreground tabular-nums">
                                                                        {span(
                                                                            booking,
                                                                        )}
                                                                    </span>
                                                                    <span className="line-clamp-3 font-semibold break-words">
                                                                        {
                                                                            booking.purpose
                                                                        }
                                                                    </span>
                                                                    {booking.requester && (
                                                                        <span className="line-clamp-1 text-xs text-muted-foreground">
                                                                            {
                                                                                booking.requester
                                                                            }
                                                                        </span>
                                                                    )}
                                                                    <StatusBadge
                                                                        status={
                                                                            booking.status
                                                                        }
                                                                    />
                                                                </button>
                                                            </td>
                                                        );
                                                    }

                                                    const isOpen = can.manage
                                                        ? true
                                                        : !isPast(day, hour);

                                                    return (
                                                        <td
                                                            key={day}
                                                            className="border-b border-l p-1"
                                                        >
                                                            {isOpen ? (
                                                                <button
                                                                    type="button"
                                                                    onClick={() =>
                                                                        setDraft(
                                                                            {
                                                                                room: current.id,
                                                                                date: day,
                                                                                start: hour,
                                                                                end:
                                                                                    hour +
                                                                                    1,
                                                                            },
                                                                        )
                                                                    }
                                                                    aria-label={t(
                                                                        'bookings.apply_slot',
                                                                        {
                                                                            room: current.name,
                                                                            date: formatDate(
                                                                                day,
                                                                            ),
                                                                            time: `${time(hour)}–${time(hour + 1)}`,
                                                                        },
                                                                    )}
                                                                    className="group flex h-12 w-full items-center justify-center rounded-md text-xs text-muted-foreground outline-none hover:bg-accent hover:text-accent-foreground focus-visible:ring-2 focus-visible:ring-ring"
                                                                >
                                                                    <Plus
                                                                        className="size-4 opacity-0 group-hover:opacity-100 group-focus-visible:opacity-100"
                                                                        aria-hidden="true"
                                                                    />
                                                                    <span className="sr-only">
                                                                        {t(
                                                                            'bookings.free',
                                                                        )}
                                                                    </span>
                                                                </button>
                                                            ) : (
                                                                <span className="block h-12 rounded-md bg-muted/40" />
                                                            )}
                                                        </td>
                                                    );
                                                })}
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </>
                )}
            </div>

            {draft && (
                <BookingForm
                    key={`${draft.booking?.id ?? 'new'}-${draft.date}-${draft.start}`}
                    draft={draft}
                    rooms={rooms}
                    hours={hours}
                    today={today}
                    canManage={can.manage}
                    onClose={() => setDraft(null)}
                />
            )}
            {shown && current && (
                <BookingDetails
                    booking={shown}
                    roomName={current.name}
                    onEdit={() => edit(shown)}
                    onClose={() => setShownId(null)}
                />
            )}
        </>
    );
}

Bookings.layout = { title: t('bookings.title') };
