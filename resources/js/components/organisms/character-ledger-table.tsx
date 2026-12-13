import { Link } from '@inertiajs/react';
import KamasText from '@/components/atoms/kamas-text';
import NetAmount from '@/components/atoms/net-amount';
import type { CharacterLedgerRow } from '@/domain/ledger';
import { show } from '@/routes/characters';

export default function CharacterLedgerTable({
    characters,
}: {
    characters: CharacterLedgerRow[];
}) {
    if (characters.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                Aucun personnage pour le moment.
            </p>
        );
    }

    return (
        <div className="overflow-x-auto rounded-lg border">
            <table className="w-full text-sm">
                <thead className="bg-muted/50 text-left text-xs text-muted-foreground">
                    <tr>
                        <th className="px-3 py-2">Personnage</th>
                        <th className="px-3 py-2">Investi</th>
                        <th className="px-3 py-2">Revendu (réalisé)</th>
                        <th className="px-3 py-2">Coût net</th>
                        <th className="px-3 py-2 italic">
                            Projeté (théorique)
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {characters.map((character) => (
                        <tr key={character.id} className="border-t">
                            <td className="px-3 py-2">
                                <Link
                                    href={show(character.id)}
                                    prefetch
                                    className="font-medium underline-offset-4 hover:underline"
                                >
                                    {character.name}
                                </Link>
                                <p className="text-xs text-muted-foreground">
                                    {character.breedClass} · {character.server}
                                </p>
                            </td>
                            <td className="px-3 py-2">
                                <KamasText value={character.ledger.invested} />
                            </td>
                            <td className="px-3 py-2">
                                <KamasText
                                    value={character.ledger.realizedResale}
                                />
                            </td>
                            <td className="px-3 py-2">
                                <NetAmount netCost={character.ledger.netCost} />
                            </td>
                            <td className="px-3 py-2 italic">
                                <NetAmount
                                    netCost={character.ledger.projectedNetCost}
                                />
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
