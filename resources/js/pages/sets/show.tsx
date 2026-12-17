import { Head } from '@inertiajs/react';
import LevelBadge from '@/components/atoms/level-badge';
import SetTabs from '@/components/molecules/set-tabs';
import ConstraintsBanner from '@/components/organisms/constraints-banner';
import EquipmentSetHeader from '@/components/organisms/equipment-set-header';
import LedgerSummary from '@/components/organisms/ledger-summary';
import SetItemTable from '@/components/organisms/set-item-table';
import type { Character } from '@/domain/characters';
import type { Ledger } from '@/domain/ledger';
import type {
    EquipmentSet,
    SetItem,
    SlotInfo,
    TransferTarget,
} from '@/domain/sets';
import { constraintsByItem } from '@/domain/stats';
import type { StatsSummary } from '@/domain/stats';
import { index, show as showCharacter } from '@/routes/characters';
import { show } from '@/routes/sets';

type Props = {
    character: Character;
    set: EquipmentSet;
    items: SetItem[];
    ledger: Ledger;
    slots: SlotInfo[];
    transferTargets: TransferTarget[];
    statsSummary: StatsSummary;
};

export default function SetsShow({
    character,
    set,
    items,
    ledger,
    slots,
    transferTargets,
    statsSummary,
}: Props) {
    return (
        <>
            <Head title={`${set.name} · ${character.name}`} />

            <div className="space-y-6 p-4 pb-16">
                <EquipmentSetHeader set={set} />
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <SetTabs setId={set.id} active="equipment" />
                    <p className="flex items-center gap-2 text-sm">
                        Niveau requis :{' '}
                        <LevelBadge level={statsSummary.requiredLevel} />
                    </p>
                </div>
                <ConstraintsBanner summary={statsSummary} items={items} />
                <LedgerSummary ledger={ledger} />
                <SetItemTable
                    setId={set.id}
                    items={items}
                    slots={slots}
                    transferTargets={transferTargets}
                    constraints={constraintsByItem(statsSummary)}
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
