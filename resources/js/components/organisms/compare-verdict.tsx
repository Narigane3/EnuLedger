import { Link } from '@inertiajs/react';
import KamasText from '@/components/atoms/kamas-text';
import LedgerStat from '@/components/molecules/ledger-stat';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    createPlan,
    describeMissing,
    formatDate,
    verdictLabel,
} from '@/domain/production';
import type {
    BuySide,
    CompareItem,
    CraftSide,
    Verdict,
} from '@/domain/production';
import { show } from '@/routes/production/plans';
import { index as tradingIndex } from '@/routes/trading';

export default function CompareVerdict({
    item,
    serverId,
    craft,
    buy,
    verdict,
    savings,
    planId,
}: {
    item: CompareItem;
    serverId: number | null;
    craft: CraftSide | null;
    buy: BuySide;
    verdict: Verdict;
    savings: number | null;
    planId: number | null;
}) {
    if (!item.hasRecipe) {
        return (
            <Alert data-test="no-recipe">
                <AlertTitle>Pas de recette</AlertTitle>
                <AlertDescription>
                    « {item.name} » ne peut pas être fabriqué : le catalogue ne
                    contient aucune recette pour cet objet.
                </AlertDescription>
            </Alert>
        );
    }

    return (
        <div className="space-y-4">
            <Alert data-test="verdict">
                <AlertTitle>{verdictLabel(verdict)}</AlertTitle>
                <AlertDescription>
                    {verdict !== 'unknown' && savings !== null ? (
                        <>
                            Économie estimée par unité :{' '}
                            <KamasText value={Math.abs(savings)} />.
                        </>
                    ) : (
                        <>
                            Relevez un prix d'achat de cet objet et les prix de
                            ses ingrédients dans le{' '}
                            <Link
                                href={tradingIndex({
                                    query:
                                        serverId === null
                                            ? {}
                                            : { server: serverId },
                                })}
                                className="underline"
                            >
                                négoce
                            </Link>
                            .
                        </>
                    )}
                </AlertDescription>
            </Alert>

            <div className="grid gap-4 md:grid-cols-2">
                <section className="space-y-2 rounded-xl border p-4">
                    <h2 className="font-semibold">Fabriquer</h2>
                    <LedgerStat
                        label="Coût unitaire"
                        hint={
                            craft?.incomplete
                                ? `Incomplet : ${describeMissing(craft.missingCount)}`
                                : undefined
                        }
                    >
                        <KamasText value={craft?.unitCost ?? null} />
                    </LedgerStat>
                </section>
                <section className="space-y-2 rounded-xl border p-4">
                    <h2 className="font-semibold">Acheter à l'HDV</h2>
                    <div className="grid gap-2 sm:grid-cols-2">
                        <LedgerStat
                            label="Dernier prix relevé"
                            hint={formatDate(buy.observedAt)}
                        >
                            <KamasText value={buy.lastUnitPrice} />
                        </LedgerStat>
                        <LedgerStat label="Prix moyen">
                            <KamasText value={buy.avgUnitPrice} />
                        </LedgerStat>
                    </div>
                </section>
            </div>

            <div>
                {planId !== null ? (
                    <Button asChild>
                        <Link href={show(planId)}>Ouvrir le plan</Link>
                    </Button>
                ) : (
                    <Button
                        disabled={serverId === null}
                        onClick={() =>
                            serverId !== null && createPlan(item.id, serverId)
                        }
                    >
                        Créer un plan
                    </Button>
                )}
            </div>
        </div>
    );
}
