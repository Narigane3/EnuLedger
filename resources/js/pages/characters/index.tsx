import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import CharacterList from '@/components/organisms/character-list';
import { Button } from '@/components/ui/button';
import type { Character } from '@/domain/characters';
import { create, index } from '@/routes/characters';

export default function CharactersIndex({
    characters,
}: {
    characters: Character[];
}) {
    return (
        <>
            <Head title="Personnages" />

            <div className="space-y-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Personnages"
                        description="Vos personnages, regroupés par serveur"
                    />
                    <Button asChild>
                        <Link href={create()}>Nouveau personnage</Link>
                    </Button>
                </div>

                <CharacterList characters={characters} />
            </div>
        </>
    );
}

CharactersIndex.layout = {
    breadcrumbs: [{ title: 'Personnages', href: index() }],
};
