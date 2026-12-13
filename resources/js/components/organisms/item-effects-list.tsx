import type { CatalogEffect } from '@/domain/catalog';

export default function ItemEffectsList({
    effects,
}: {
    effects: CatalogEffect[];
}) {
    if (effects.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                Aucune caractéristique.
            </p>
        );
    }

    return (
        <ul className="space-y-1 text-sm">
            {effects.map((effect, position) => (
                <li key={`${effect.stat}-${position}`}>{effect.formatted}</li>
            ))}
        </ul>
    );
}
