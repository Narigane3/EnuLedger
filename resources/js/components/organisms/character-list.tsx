import { Link } from '@inertiajs/react';
import CharacterCard from '@/components/molecules/character-card';
import { Button } from '@/components/ui/button';
import { groupByServer } from '@/domain/characters';
import type { Character } from '@/domain/characters';
import { create } from '@/routes/characters';

export default function CharacterList({
    characters,
}: {
    characters: Character[];
}) {
    if (characters.length === 0) {
        return (
            <div className="flex flex-col items-center gap-4 rounded-xl border border-dashed p-10 text-center">
                <p className="text-muted-foreground">
                    Vous n&apos;avez encore aucun personnage.
                </p>
                <Button asChild>
                    <Link href={create()}>Créer mon premier personnage</Link>
                </Button>
            </div>
        );
    }

    return (
        <div className="space-y-8">
            {groupByServer(characters).map(
                ({ server, characters: serverCharacters }) => (
                    <section key={server.id} className="space-y-3">
                        <h2 className="text-sm font-medium text-muted-foreground">
                            {server.name}
                        </h2>
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {serverCharacters.map((character) => (
                                <CharacterCard
                                    key={character.id}
                                    character={character}
                                />
                            ))}
                        </div>
                    </section>
                ),
            )}
        </div>
    );
}
