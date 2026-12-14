import { Link } from '@inertiajs/react';
import { Info, MapPin, Pencil, Users } from 'lucide-react';
import { FormDialog, type FormErrors } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import { StaffAvatar } from '@/components/staff/staff-avatar';
import { TextAreaField } from '@/components/text-area-field';
import { TextField } from '@/components/text-field';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { t } from '@/lib/i18n';
import { update } from '@/routes/facilities';
import { profile } from '@/routes/staff';

export type Room = {
    id: number;
    type: 'lab' | 'lecture';
    name: string;
    location: string | null;
    capacity: number | null;
    description: string | null;
    /** One item on each line. */
    equipment: string | null;
    supervisor: {
        id: number;
        name: string;
        position: string;
        photo: string | null;
    } | null;
};

export type Supervisors = { id: number; name: string }[];

function Nothing() {
    return (
        <p className="text-sm text-muted-foreground">{t('facilities.empty')}</p>
    );
}

/** What is in a room, and who looks after it. */
export function RoomDetails({
    room,
    picture,
    background,
}: {
    room: Room;
    picture: string;
    background: string;
}) {
    const equipment = (room.equipment ?? '')
        .split('\n')
        .map((line) => line.trim())
        .filter(Boolean);

    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    aria-label={`${t('facilities.more')}: ${room.name}`}
                >
                    <Info aria-hidden="true" />
                    {t('facilities.more')}
                </Button>
            </DialogTrigger>
            <DialogContent
                aria-describedby={undefined}
                className="max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-2xl"
            >
                <DialogTitle className="pr-6 text-xl leading-snug">
                    {room.name}
                </DialogTitle>
                <div className={`rounded-lg ${background}`}>
                    <img
                        src={picture}
                        alt=""
                        width={720}
                        height={495}
                        className="mx-auto h-44 w-auto object-contain sm:h-56"
                    />
                </div>
                {(room.location || room.capacity) && (
                    <ul className="flex flex-wrap gap-x-6 gap-y-2 text-sm">
                        {room.location && (
                            <li className="flex items-center gap-2">
                                <MapPin
                                    className="size-4 shrink-0 text-primary"
                                    aria-hidden="true"
                                />
                                {room.location}
                            </li>
                        )}
                        {room.capacity && (
                            <li className="flex items-center gap-2">
                                <Users
                                    className="size-4 shrink-0 text-primary"
                                    aria-hidden="true"
                                />
                                {t('facilities.people', {
                                    count: room.capacity,
                                })}
                            </li>
                        )}
                    </ul>
                )}
                <section className="space-y-2">
                    <h3 className="font-semibold text-navy">
                        {t('facilities.description')}
                    </h3>
                    {room.description ? (
                        <p className="text-sm leading-relaxed break-words whitespace-pre-line">
                            {room.description}
                        </p>
                    ) : (
                        <Nothing />
                    )}
                </section>
                <section className="space-y-2">
                    <h3 className="font-semibold text-navy">
                        {t('facilities.equipment')}
                    </h3>
                    {equipment.length > 0 ? (
                        <ul className="grid list-disc gap-x-8 gap-y-1.5 pl-5 text-sm break-words marker:text-primary sm:grid-cols-2">
                            {equipment.map((item, index) => (
                                <li key={index}>{item}</li>
                            ))}
                        </ul>
                    ) : (
                        <Nothing />
                    )}
                </section>
                <section className="space-y-2">
                    <h3 className="font-semibold text-navy">
                        {t('facilities.supervisor')}
                    </h3>
                    {room.supervisor ? (
                        <Link
                            href={profile(room.supervisor.id)}
                            className="flex items-center gap-3 rounded-md border p-3 outline-none hover:border-primary focus-visible:ring-[3px] focus-visible:ring-ring"
                        >
                            <StaffAvatar
                                name={room.supervisor.name}
                                photo={room.supervisor.photo}
                                className="size-12"
                            />
                            <span className="min-w-0">
                                <span className="block font-medium break-words">
                                    {room.supervisor.name}
                                </span>
                                <span className="block text-sm text-muted-foreground">
                                    {room.supervisor.position}
                                </span>
                            </span>
                        </Link>
                    ) : (
                        <Nothing />
                    )}
                </section>
            </DialogContent>
        </Dialog>
    );
}

function RoomFields({
    room,
    staff,
    errors,
}: {
    room: Room;
    staff: Supervisors;
    errors: FormErrors;
}) {
    return (
        <>
            <TextField
                name="name"
                label={t('common.name')}
                errors={errors}
                required
                maxLength={100}
                defaultValue={room.name}
            />
            <div className="grid gap-2">
                <Label htmlFor="supervisor_id">
                    {t('facilities.supervisor')}
                </Label>
                <NativeSelect
                    id="supervisor_id"
                    name="supervisor_id"
                    defaultValue={room.supervisor?.id ?? ''}
                    aria-invalid={errors.supervisor_id ? true : undefined}
                >
                    <option value="">{t('common.none')}</option>
                    {staff.map((person) => (
                        <option key={person.id} value={person.id}>
                            {person.name}
                        </option>
                    ))}
                </NativeSelect>
                <InputError message={errors.supervisor_id} />
            </div>
            <TextField
                name="location"
                label={t('facilities.location')}
                hint={t('facilities.location_hint')}
                errors={errors}
                defaultValue={room.location ?? undefined}
            />
            <TextField
                name="capacity"
                type="number"
                min={1}
                label={t('facilities.capacity')}
                errors={errors}
                defaultValue={room.capacity ?? undefined}
            />
            <TextAreaField
                name="description"
                label={t('facilities.description')}
                maxLength={1000}
                defaultValue={room.description ?? undefined}
                errors={errors}
            />
            <TextAreaField
                name="equipment"
                label={t('facilities.equipment')}
                rows={6}
                maxLength={2000}
                defaultValue={room.equipment ?? undefined}
                errors={errors}
            />
        </>
    );
}

/** For administrators. */
export function EditRoomDialog({
    room,
    staff,
}: {
    room: Room;
    staff: Supervisors;
}) {
    return (
        <FormDialog
            label={t('facilities.edit')}
            title={t('facilities.edit_title', { name: room.name })}
            icon={<Pencil aria-hidden="true" />}
            description={t('facilities.edit_hint')}
            submitLabel={t('account.save')}
            form={update.form(room.id)}
            noValidate
        >
            {(errors) => (
                <RoomFields room={room} staff={staff} errors={errors} />
            )}
        </FormDialog>
    );
}
