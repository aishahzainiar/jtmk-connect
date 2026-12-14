import { Head } from '@inertiajs/react';
import { FacilitiesPanel } from '@/components/facilities/facilities-panel';
import type { Room, Supervisors } from '@/components/facilities/room-details';
import { t } from '@/lib/i18n';

type Props = {
    rooms: Room[];
    /** Null for people who cannot change a room. */
    staff: Supervisors | null;
};

export default function Facilities({ rooms, staff }: Props) {
    return (
        <>
            <Head title={t('nav.facilities')} />
            <FacilitiesPanel rooms={rooms} staff={staff} />
        </>
    );
}

Facilities.layout = { title: t('nav.facilities') };
