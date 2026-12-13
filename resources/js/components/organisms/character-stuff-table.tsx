import { Link } from '@inertiajs/react';
import NetAmount from '@/components/atoms/net-amount';
import type { CharacterStuff } from '@/domain/economy';
import { show } from '@/routes/characters';

/** Net cost of the stuff of each character over the period (trading is per server, not per character). */
export default function CharacterStuffTable({
    characters,
}: {
    characters: CharacterStuff[];
}) {
    if (characters.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                Aucun stuff enregistré.
            </p>
        );
    }

    return (
        <ul className="divide-y rounded-xl border">
            {characters.map((character) => (
                <li
                    key={character.id}
                    className="flex items-center justify-between gap-3 p-3 text-sm"
                >
                    <Link
                        href={show(character.id)}
                        className="font-medium hover:underline"
                    >
                        {character.name}
                    </Link>
                    <NetAmount netCost={character.stuffNet} />
                </li>
            ))}
        </ul>
    );
}
