import { Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import {
    describeNextTier,
    describePanoplieTier,
    formatSigned,
    panoplieProgress,
} from '@/domain/stats';
import type { PanopliePanel } from '@/domain/stats';
import { index as catalogIndex, show as catalogShow } from '@/routes/catalog';
import { show as showGameSet } from '@/routes/catalog/game-sets';

/** Panoplies present in the set: pieces owned, active bonus, next tier and the pieces still missing. */
export default function PanopliesPanel({
    panoplies,
    setId,
}: {
    panoplies: PanopliePanel[];
    setId: number;
}) {
    if (panoplies.length === 0) {
        return (
            <p className="rounded-xl border border-dashed p-6 text-sm text-muted-foreground">
                Aucune panoplie dans cet ensemble pour l&apos;instant.
            </p>
        );
    }

    return (
        <div className="grid gap-4 lg:grid-cols-2">
            {panoplies.map((panoplie) => {
                const next = describeNextTier(panoplie);

                return (
                    <article
                        key={panoplie.gameSetId}
                        className="space-y-3 rounded-xl border p-4"
                        data-test="panoplie-panel"
                    >
                        <header className="flex items-start justify-between gap-2">
                            <Link
                                href={showGameSet(panoplie.gameSetId)}
                                className="font-medium hover:underline"
                            >
                                {panoplie.name}
                            </Link>
                            <span className="text-sm tabular-nums">
                                {panoplie.owned}/{panoplie.total}
                            </span>
                        </header>

                        <div
                            className="h-2 overflow-hidden rounded-full bg-muted"
                            role="progressbar"
                            aria-valuenow={panoplieProgress(panoplie)}
                            aria-valuemin={0}
                            aria-valuemax={100}
                        >
                            <div
                                className="h-full bg-primary"
                                style={{
                                    width: `${panoplieProgress(panoplie)}%`,
                                }}
                            />
                        </div>

                        <div className="space-y-1 text-sm">
                            <p className="font-medium">
                                {describePanoplieTier(panoplie)}
                            </p>
                            {panoplie.activeEffects.length > 0 && (
                                <p className="text-muted-foreground">
                                    {panoplie.activeEffects
                                        .map(
                                            (effect) =>
                                                `${formatSigned(effect.value)} ${effect.stat}`,
                                        )
                                        .join(' · ')}
                                </p>
                            )}
                            {next && (
                                <p className="text-xs text-muted-foreground">
                                    {next}
                                </p>
                            )}
                        </div>

                        {panoplie.missingPieces.length > 0 && (
                            <div className="space-y-1">
                                <p className="text-xs text-muted-foreground">
                                    Pièces manquantes
                                </p>
                                <ul className="space-y-1">
                                    {panoplie.missingPieces.map((piece) => (
                                        <li
                                            key={piece.catalogItemId}
                                            className="flex items-center justify-between gap-2 text-sm"
                                        >
                                            <Link
                                                href={catalogShow(
                                                    piece.catalogItemId,
                                                )}
                                                className="hover:underline"
                                            >
                                                {piece.name}
                                                <span className="ml-1 text-xs text-muted-foreground">
                                                    niv. {piece.level}
                                                </span>
                                            </Link>
                                            <Link
                                                href={catalogIndex({
                                                    query: {
                                                        set: panoplie.gameSetId,
                                                        for_set: setId,
                                                    },
                                                })}
                                                className="inline-flex items-center gap-1 text-xs underline"
                                            >
                                                <Plus className="size-3" />{' '}
                                                Ajouter
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}
                    </article>
                );
            })}
        </div>
    );
}
