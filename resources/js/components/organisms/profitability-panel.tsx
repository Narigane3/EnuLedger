import KamasText from '@/components/atoms/kamas-text';
import MarginAmount from '@/components/atoms/margin-amount';
import VerdictLight from '@/components/atoms/verdict-light';
import LedgerStat from '@/components/molecules/ledger-stat';
import {
    describePerHour,
    describeThresholds,
    expectedPriceSourceLabel,
    isIndicative,
    sensitivityRows,
} from '@/domain/profitability';
import type { Profitability } from '@/domain/profitability';
import { describeMargin } from '@/domain/trading';

/**
 * Profitability of a production plan (CDC §5.13). Every figure is computed by the backend from prices the
 * user typed: the panel is indicative and says so.
 */
export default function ProfitabilityPanel({
    profitability,
}: {
    profitability: Profitability | null;
}) {
    if (profitability === null) {
        return (
            <section
                aria-label="Rentabilité"
                className="space-y-2 rounded-xl border border-dashed p-4"
            >
                <h2 className="text-base font-semibold">Rentabilité</h2>
                <p className="text-sm text-muted-foreground">
                    Indiquez un prix de vente attendu (ou relevez le prix de
                    l&apos;objet fabriqué dans le négoce) pour estimer la marge.
                </p>
            </section>
        );
    }

    const source = expectedPriceSourceLabel(profitability.expectedPriceSource);

    return (
        <section aria-label="Rentabilité" className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h2 className="text-base font-semibold">Rentabilité</h2>
                <VerdictLight verdict={profitability.verdict} />
            </div>

            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <LedgerStat
                    label="Prix de vente attendu"
                    hint={source ? `Source : ${source}` : undefined}
                >
                    <KamasText value={profitability.expectedUnitPrice} />
                </LedgerStat>
                <LedgerStat
                    label="Taxe HDV par unité"
                    hint={`Taux de ${profitability.taxRate.toLocaleString('fr-FR', { maximumFractionDigits: 2 })} %`}
                >
                    <KamasText value={profitability.taxPerUnit} />
                </LedgerStat>
                <LedgerStat label="Revenu net par unité">
                    <KamasText value={profitability.netRevenuePerUnit} />
                </LedgerStat>
                <LedgerStat label="Coût par unité">
                    <KamasText value={profitability.unitCost} />
                </LedgerStat>
                <LedgerStat label="Marge par unité">
                    <MarginAmount value={profitability.marginPerUnit} />
                </LedgerStat>
                <LedgerStat label="Marge totale">
                    <MarginAmount value={profitability.marginTotal} />
                </LedgerStat>
                <LedgerStat label="Rentabilité">
                    <strong className="tabular-nums">
                        {describeMargin(profitability.marginPercent)}
                    </strong>
                </LedgerStat>
                <LedgerStat
                    label="Marge par heure"
                    hint={
                        profitability.marginPerHour === null
                            ? 'Indiquez le temps total dans le plan'
                            : undefined
                    }
                >
                    <span className="tabular-nums">
                        {describePerHour(profitability.marginPerHour)}
                    </span>
                </LedgerStat>
            </div>

            <div className="grid gap-4 lg:grid-cols-2">
                <LedgerStat
                    label="Seuil de rentabilité"
                    hint="Prix de vente minimal pour une marge nette nulle, taxe comprise"
                >
                    <KamasText value={profitability.breakEvenPrice} />
                </LedgerStat>

                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-sm">
                        <caption className="p-2 text-left text-xs text-muted-foreground">
                            Sensibilité : marge par unité si une hypothèse varie
                            de 10 %
                        </caption>
                        <tbody>
                            {sensitivityRows(profitability.sensitivity).map(
                                (row) => (
                                    <tr key={row.key} className="border-t">
                                        <th
                                            scope="row"
                                            className="p-2 text-left font-normal"
                                        >
                                            {row.label}
                                        </th>
                                        <td className="p-2 text-right">
                                            <MarginAmount value={row.margin} />
                                        </td>
                                    </tr>
                                ),
                            )}
                        </tbody>
                    </table>
                </div>
            </div>

            <p className="text-xs text-muted-foreground">
                {describeThresholds(profitability.thresholds)} Les seuils se
                règlent dans les paramètres économiques.
            </p>
            <p className="text-xs text-muted-foreground">
                Indicatif : ces chiffres reposent sur des prix que vous avez
                saisis, pas sur le marché réel.
                {isIndicative(profitability) &&
                    ' Le coût est incomplet ou le prix de vente attendu inconnu : le feu est à prendre avec prudence.'}
            </p>
        </section>
    );
}
