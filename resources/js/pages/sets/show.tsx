import { Head } from '@inertiajs/react';
import EquipmentSetHeader from '@/components/organisms/equipment-set-header';
import SetItemTable from '@/components/organisms/set-item-table';
import type { Character } from '@/domain/characters';
import type {
    EquipmentSet,
    SetItem,
    SlotInfo,
    TransferTarget,
} from '@/domain/sets';
import { index, show as showCharacter } from '@/routes/characters';
import { show } from '@/routes/sets';

type Props = {
    character: Character;
    set: EquipmentSet;
    items: SetItem[];
    slots: SlotInfo[];
    transferTargets: TransferTarget[];
};

export default function SetsShow({
    character,
    set,
    items,
    slots,
    transferTargets,
}: Props) {
    return (
        <>
            <Head title={`${set.name} · ${character.name}`} />

            <div className="space-y-6 p-4">
                <EquipmentSetHeader set={set} />
                <SetItemTable
                    setId={set.id}
                    items={items}
                    slots={slots}
                    transferTargets={transferTargets}
                />
            </div>
        </>
    );
}

SetsShow.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Personnages', href: index() },
        {
            title: props.character.name,
            href: showCharacter(props.character.id),
        },
        { title: props.set.name, href: show(props.set.id) },
    ],
});
