import { Head } from '@inertiajs/react';
import { FacilitiesPanel } from '@/components/facilities/facilities-panel';
import { t } from '@/lib/i18n';

export default function Facilities() {
    return (
        <>
            <Head title={t('nav.facilities')} />
            <FacilitiesPanel />
        </>
    );
}

Facilities.layout = { title: t('nav.facilities') };
