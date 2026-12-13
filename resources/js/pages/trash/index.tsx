import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import TrashRow from '@/components/molecules/trash-row';
import TrashSection from '@/components/organisms/trash-section';
import { TRASH_RETENTION_DAYS } from '@/domain/trash';
import type { TrashedCharacter, TrashedSet } from '@/domain/trash';
import { index } from '@/routes/trash';

export default function TrashIndex({
    characters,
    sets,
}: {
    characters: TrashedCharacter[];
    sets: TrashedSet[];
}) {
    return (
        <>
            <Head title="Corbeille" />

            <div className="space-y-8 p-4">
                <Heading
                    title="Corbeille"
                    description={`Les personnages et ensembles supprimés sont conservés ${TRASH_RETENTION_DAYS} jours, puis effacés définitivement.`}
                />

                <TrashSection
                    title="Personnages"
                    description="Restaurer un personnage restaure aussi ses ensembles."
                    empty="Aucun personnage supprimé."
                    count={characters.length}
                >
                    {characters.map((character) => (
                        <TrashRow
                            key={character.id}
                            kind="character"
                            id={character.id}
                            title={character.name}
                            subtitle={`${character.breedClass} · ${character.server}`}
                            deletedAt={character.deletedAt}
                            daysLeft={character.daysLeft}
                        />
                    ))}
                </TrashSection>

                <TrashSection
                    title="Ensembles"
                    description="Un ensemble ne peut être restauré que si son personnage existe encore."
                    empty="Aucun ensemble supprimé."
                    count={sets.length}
                >
                    {sets.map((set) => (
                        <TrashRow
                            key={set.id}
                            kind="set"
                            id={set.id}
                            title={set.name}
                            subtitle={`Personnage : ${set.characterName}`}
                            deletedAt={set.deletedAt}
                            daysLeft={set.daysLeft}
                        />
                    ))}
                </TrashSection>
            </div>
        </>
    );
}

TrashIndex.layout = {
    breadcrumbs: [{ title: 'Corbeille', href: index() }],
};
