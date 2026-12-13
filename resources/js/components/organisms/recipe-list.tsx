import { Link } from '@inertiajs/react';
import type { CatalogRecipeLine } from '@/domain/catalog';
import { show } from '@/routes/catalog';

export default function RecipeList({
    recipe,
}: {
    recipe: CatalogRecipeLine[];
}) {
    return (
        <ul className="space-y-1 text-sm">
            {recipe.map((line) => (
                <li key={`${line.name}-${line.catalogItemId ?? 'x'}`}>
                    <span className="tabular-nums">{line.quantity} ×</span>{' '}
                    {line.catalogItemId === null ? (
                        line.name
                    ) : (
                        <Link
                            href={show(line.catalogItemId)}
                            className="underline-offset-4 hover:underline"
                        >
                            {line.name}
                        </Link>
                    )}
                </li>
            ))}
        </ul>
    );
}
