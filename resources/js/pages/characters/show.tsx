import { Head, Link } from '@inertiajs/react';
import Tag from '@/components/atoms/tag';
import Heading from '@/components/heading';
import DeleteCharacterDialog from '@/components/organisms/delete-character-dialog';
import { Button } from '@/components/ui/button';
import type { Character } from '@/domain/characters';
import { describeCharacter } from '@/domain/characters';
import { edit, index, show } from '@/routes/characters';

export default function CharactersShow({
    character,
}: {
    character: Character;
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

                <p className="text-sm text-muted-foreground">
                    Les ensembles d&apos;équipement de ce personnage seront
                    disponibles prochainement.
                </p>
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
