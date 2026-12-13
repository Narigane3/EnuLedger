import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import ImportUploadForm from '@/components/organisms/import-upload-form';
import type { Character } from '@/domain/characters';
import { index, show } from '@/routes/characters';
import { create } from '@/routes/characters/import';

export default function CharactersImport({
    character,
}: {
    character: Character;
}) {
    return (
        <>
            <Head title={`Importer un tableur — ${character.name}`} />

            <div className="space-y-6 p-4">
                <Heading
                    title="Importer un tableur"
                    description={`Crée un ensemble pour ${character.name} à partir d'un tableur CSV`}
                />
                <ImportUploadForm characterId={character.id} />
            </div>
        </>
    );
}

CharactersImport.layout = (props: { character: Character }) => ({
    breadcrumbs: [
        { title: 'Personnages', href: index() },
        { title: props.character.name, href: show(props.character.id) },
        { title: 'Importer', href: create(props.character.id) },
    ],
});
