import { Head } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import SegmentedControl from '@/components/molecules/segmented-control';
import ReferencePanel from '@/components/organisms/reference-panel';
import { REFERENCE_TABS } from '@/domain/admin';
import type { ReferenceType, ReferencesData } from '@/domain/admin';
import { index } from '@/routes/admin/referentials';

export default function AdminReferentials(props: ReferencesData) {
    const [type, setType] = useState<ReferenceType>('classes');

    return (
        <>
            <Head title="Référentiels" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Référentiels"
                    description="Classes, serveurs et emplacements d’équipement. Un élément utilisé ne peut pas être supprimé."
                />

                <SegmentedControl
                    label="Type"
                    value={type}
                    options={REFERENCE_TABS}
                    onChange={setType}
                />

                <ReferencePanel type={type} rows={props[type]} />
            </div>
        </>
    );
}

AdminReferentials.layout = {
    breadcrumbs: [{ title: 'Référentiels', href: index() }],
};
