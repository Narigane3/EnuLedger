import { Head, Link } from '@inertiajs/react';
import Tag from '@/components/atoms/tag';
import Heading from '@/components/heading';
import LedgerSummary from '@/components/organisms/ledger-summary';
import CreateSetForm from '@/components/organisms/create-set-form';
import EquipmentSetList from '@/components/organisms/equipment-set-list';
import DeleteCharacterDialog from '@/components/organisms/delete-character-dialog';
import { Button } from '@/components/ui/button';
import type { Character } from '@/domain/characters';
import { describeCharacter } from '@/domain/characters';
import type { Ledger, SetLedger } from '@/domain/ledger';
import type { EquipmentSet } from '@/domain/sets';
import { edit, index, show } from '@/routes/characters';

export default function CharactersShow({
    character,
    sets,
    ledger,
    setLedgers,
}: {
    character: Character;
    sets: EquipmentSet[];
    ledger: Ledger;
    setLedgers: SetLedger[];
}) {
    return (
        <>
            <Head title={character.name} />

            <div className="space-y-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title={character.name}
                        description={describeCharacter(character)}
                    />
                    <div className="flex gap-2">
                        <Button variant="secondary" asChild>
                            <Link href={edit(character.id)}>Modifier</Link>
                        </Button>
                        <DeleteCharacterDialog character={character} />
                    </div>
                </div>

                <div className="flex flex-wrap gap-2">
                    <Tag>{character.breedClass.name}</Tag>
                    <Tag>{character.server.name}</Tag>
                </div>

                {character.notes && (
                    <p className="max-w-xl text-sm whitespace-pre-line">
                        {character.notes}
                    </p>
                )}

                <section className="space-y-4">
                    <h2 className="text-sm font-medium text-muted-foreground">
                        Bilan économique
                    </h2>
                    <LedgerSummary ledger={ledger} />
                </section>

                <section className="space-y-4">
                    <h2 className="text-sm font-medium text-muted-foreground">
                        Ensembles d&apos;équipement
                    </h2>
                    <EquipmentSetList sets={sets} setLedgers={setLedgers} />
                    <CreateSetForm characterId={character.id} />
                </section>
            </div>
        </>
    );
}

CharactersShow.layout = (props: { character: Character }) => ({
    breadcrumbs: [
        { title: 'Personnages', href: index() },
        { title: props.character.name, href: show(props.character.id) },
    ],
});
