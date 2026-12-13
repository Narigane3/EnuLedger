import { Head } from '@inertiajs/react';
import CharacterController from '@/actions/App/Http/Controllers/Characters/CharacterController';
import Heading from '@/components/heading';
import CharacterForm from '@/components/organisms/character-form';
import type { CharacterReferences } from '@/domain/characters';
import { create, index } from '@/routes/characters';

export default function CharactersCreate(references: CharacterReferences) {
    return (
        <>
            <Head title="Nouveau personnage" />

            <div className="p-4">
                <Heading
                    title="Nouveau personnage"
                    description="Indiquez le nom, la classe et le serveur"
                />
                <CharacterForm
                    formAction={CharacterController.store.form()}
                    references={references}
                    submitLabel="Créer le personnage"
                />
            </div>
        </>
    );
}

CharactersCreate.layout = {
    breadcrumbs: [
        { title: 'Personnages', href: index() },
        { title: 'Nouveau', href: create() },
    ],
};
