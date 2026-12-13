import { Link } from '@inertiajs/react';
import ItemImage from '@/components/atoms/item-image';
import KamasText from '@/components/atoms/kamas-text';
import KamasInput from '@/components/molecules/kamas-input';
import PlanOptionSelect from '@/components/molecules/plan-option-select';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import {
    MAX_SHARE,
    PRICE_SOURCES,
    SUPPLY_MODES,
    savePlanLine,
    showsHarvestedShare,
} from '@/domain/production';
import type { PlanLine } from '@/domain/production';
import { describeStaleCount } from '@/domain/profitability';
import { formatDate } from '@/domain/production';
import { show } from '@/routes/catalog';

export default function PlanLinesTable({
    planId,
    lines,
    locked,
}: {
    planId: number;
    lines: PlanLine[];
    locked: boolean;
}) {
    const staleCount = lines.filter((line) => line.priceStale).length;

    return (
        <div className="space-y-3">
            {staleCount > 0 && (
                <Alert data-test="stale-banner">
                    <AlertTitle>{describeStaleCount(staleCount)}</AlertTitle>
                    <AlertDescription>
                        Ces prix datent d&apos;avant le seuil de fraîcheur de
                        vos paramètres économiques : la marge calculée peut
                        s&apos;écarter du marché actuel. Relevez des prix plus
                        récents dans le négoce.
                    </AlertDescription>
                </Alert>
            )}
            <div className="overflow-x-auto rounded-xl border">
                <table className="w-full min-w-[64rem] text-sm">
                    <thead className="bg-muted/50 text-left text-xs text-muted-foreground">
                        <tr>
                            <th className="px-2 py-2">Ingrédient</th>
                            <th className="px-2 py-2 text-right">Par unité</th>
                            <th className="px-2 py-2 text-right">Total</th>
                            <th className="px-2 py-2">Source du prix</th>
                            <th className="px-2 py-2">Approvisionnement</th>
                            <th className="px-2 py-2">Fabriquer</th>
                            <th className="px-2 py-2 text-right">
                                Prix unitaire
                            </th>
                            <th className="px-2 py-2 text-right">
                                Coût / unité
                            </th>
                            <th className="px-2 py-2 text-right">Stock</th>
                            <th className="px-2 py-2 text-right">À acheter</th>
                        </tr>
                    </thead>
                    <tbody>
                        {lines.map((line) => (
                            <tr
                                key={line.id}
                                className="border-t align-top"
                                data-test="plan-line"
                            >
                                <td className="px-2 py-1.5">
                                    <div className="flex items-center gap-2">
                                        {line.imageUrl && (
                                            <ItemImage
                                                src={line.imageUrl}
                                                alt={line.ingredientName}
                                                className="size-8"
                                            />
                                        )}
                                        {line.ingredientCatalogItemId !==
                                        null ? (
                                            <Link
                                                href={show(
                                                    line.ingredientCatalogItemId,
                                                )}
                                                className="hover:underline"
                                            >
                                                {line.ingredientName}
                                            </Link>
                                        ) : (
                                            <span>{line.ingredientName}</span>
                                        )}
                                    </div>
                                </td>
                                <td className="px-2 py-1.5 text-right tabular-nums">
                                    {line.quantityPerUnit.toLocaleString(
                                        'fr-FR',
                                    )}
                                </td>
                                <td className="px-2 py-1.5 text-right tabular-nums">
                                    {line.totalQuantity.toLocaleString('fr-FR')}
                                </td>
                                <td className="space-y-1 px-2 py-1.5">
                                    <PlanOptionSelect
                                        label="Source du prix"
                                        value={line.priceSource}
                                        options={PRICE_SOURCES}
                                        onChange={(value) =>
                                            savePlanLine(
                                                planId,
                                                line.id,
                                                'price_source',
                                                value,
                                            )
                                        }
                                    />
                                    {line.priceSource === 'manual' && (
                                        <KamasInput
                                            label="Prix saisi"
                                            value={line.manualUnitPrice}
                                            onCommit={(value) =>
                                                savePlanLine(
                                                    planId,
                                                    line.id,
                                                    'manual_unit_price',
                                                    value,
                                                )
                                            }
                                        />
                                    )}
                                </td>
                                <td className="space-y-1 px-2 py-1.5">
                                    <PlanOptionSelect
                                        label="Approvisionnement"
                                        value={line.supplyMode}
                                        options={SUPPLY_MODES}
                                        onChange={(value) =>
                                            savePlanLine(
                                                planId,
                                                line.id,
                                                'supply_mode',
                                                value,
                                            )
                                        }
                                    />
                                    {showsHarvestedShare(line.supplyMode) && (
                                        <label className="flex items-center gap-1 text-xs text-muted-foreground">
                                            <Input
                                                key={
                                                    line.harvestedShare ??
                                                    'none'
                                                }
                                                type="number"
                                                min={0}
                                                max={MAX_SHARE}
                                                defaultValue={
                                                    line.harvestedShare ?? ''
                                                }
                                                aria-label="Part récoltée en pourcentage"
                                                className="h-8 w-20"
                                                onBlur={(event) => {
                                                    const text =
                                                        event.target.value.trim();
                                                    const next =
                                                        text === ''
                                                            ? null
                                                            : Number(text);

                                                    if (
                                                        next !==
                                                        line.harvestedShare
                                                    ) {
                                                        savePlanLine(
                                                            planId,
                                                            line.id,
                                                            'harvested_share',
                                                            next,
                                                        );
                                                    }
                                                }}
                                            />
                                            % récolté
                                        </label>
                                    )}
                                </td>
                                <td className="px-2 py-1.5">
                                    {line.hasRecipe ? (
                                        <label className="flex items-center gap-2 text-xs">
                                            <Checkbox
                                                checked={line.craftIntermediate}
                                                disabled={locked}
                                                onCheckedChange={(checked) =>
                                                    savePlanLine(
                                                        planId,
                                                        line.id,
                                                        'craft_intermediate',
                                                        checked === true,
                                                    )
                                                }
                                            />
                                            Fabriquer l'intermédiaire
                                        </label>
                                    ) : (
                                        <span className="text-xs text-muted-foreground">
                                            —
                                        </span>
                                    )}
                                </td>
                                <td className="px-2 py-1.5 text-right">
                                    {line.priceMissing ? (
                                        <span
                                            className="text-xs font-medium text-red-600 dark:text-red-400"
                                            data-test="price-missing"
                                        >
                                            Prix manquant
                                        </span>
                                    ) : (
                                        <KamasText value={line.unitPrice} />
                                    )}
                                    {line.observedAt && !line.priceMissing && (
                                        <div className="mt-0.5 flex flex-wrap justify-end gap-1 text-xs text-muted-foreground">
                                            <span>
                                                relevé du{' '}
                                                {formatDate(line.observedAt)}
                                            </span>
                                            {line.priceStale && (
                                                <Badge
                                                    variant="outline"
                                                    className="border-amber-500 text-amber-700 dark:text-amber-400"
                                                    data-test="stale-badge"
                                                >
                                                    Prix ancien
                                                </Badge>
                                            )}
                                        </div>
                                    )}
                                </td>
                                <td className="px-2 py-1.5 text-right">
                                    <KamasText value={line.lineCostPerUnit} />
                                </td>
                                <td className="px-2 py-1.5 text-right tabular-nums">
                                    {line.stockQuantity.toLocaleString('fr-FR')}
                                </td>
                                <td className="px-2 py-1.5 text-right">
                                    <span className="tabular-nums">
                                        {line.toBuy.toLocaleString('fr-FR')}
                                    </span>
                                    <br />
                                    <span className="text-xs text-muted-foreground">
                                        <KamasText value={line.toBuyCost} />
                                    </span>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </div>
    );
}
