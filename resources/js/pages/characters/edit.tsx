import { Head } from '@inertiajs/react';
import CharacterController from '@/actions/App/Http/Controllers/Characters/CharacterController';
import Heading from '@/components/heading';
import CharacterForm from '@/components/organisms/character-form';
import type { Character, CharacterReferences } from '@/domain/characters';
import { edit, index, show } from '@/routes/characters';

type Props = CharacterReferences & { character: Character };

export default function CharactersEdit({ character, ...references }: Props) {
    return (
        <>
            <Head title={`Modifier ${character.name}`} />

            <div className="p-4">
                <Heading
                    title={`Modifier ${character.name}`}
                    description="Nom, classe, serveur et notes"
                />
                <CharacterForm
                    formAction={CharacterController.update.form(character.id)}
                    references={references}
                    character={character}
                    submitLabel="Enregistrer"
                />
            </div>
        </>
    );
}

CharactersEdit.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Personnages', href: index() },
        { title: props.character.name, href: show(props.character.id) },
        { title: 'Modifier', href: edit(props.character.id) },
    ],
});
