import { Link } from '@inertiajs/react';
import KamasText from '@/components/atoms/kamas-text';
import PriorityBadge from '@/components/atoms/priority-badge';
import Tag from '@/components/atoms/tag';
import MarkBoughtDialog from '@/components/organisms/mark-bought-dialog';
import { Checkbox } from '@/components/ui/checkbox';
import { itemAnchor, lineTitle } from '@/domain/purchases';
import type { PurchaseLine } from '@/domain/purchases';
import { show } from '@/routes/sets';

export default function PurchaseTable({
    lines,
    hasBudget,
    selected,
    onToggle,
}: {
    lines: PurchaseLine[];
    hasBudget: boolean;
    selected: ReadonlySet<number>;
    onToggle: (id: number) => void;
}) {
    if (lines.length === 0) {
        return (
            <div className="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                Aucun achat prévu. Passez des lignes de vos ensembles au statut
                « À acheter » et indiquez un prix estimé pour les voir ici.
            </div>
        );
    }

    return (
        <div className="overflow-x-auto rounded-xl border">
            <table className="w-full text-sm">
                <caption className="sr-only">
                    Achats prévus dans l&apos;ordre d&apos;achat suggéré
                </caption>
                <thead className="text-left text-xs text-muted-foreground">
                    <tr className="border-b">
                        <th scope="col" className="w-10 p-2">
                            <span className="sr-only">Simuler</span>
                        </th>
                        <th scope="col" className="p-2">
                            Priorité
                        </th>
                        <th scope="col" className="p-2">
                            Item
                        </th>
                        <th scope="col" className="p-2">
                            Ensemble
                        </th>
                        <th scope="col" className="p-2">
                            Emplacement
                        </th>
                        <th scope="col" className="p-2 text-right">
                            Prix estimé
                        </th>
                        <th scope="col" className="p-2 text-right">
                            Cumul
                        </th>
                        <th scope="col" className="p-2">
                            <span className="sr-only">Actions</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {lines.map((line) => (
                        <tr
                            key={line.setItemId}
                            className="border-b last:border-b-0"
                            data-test="purchase-line"
                        >
                            <td className="p-2">
                                <Checkbox
                                    checked={selected.has(line.setItemId)}
                                    onCheckedChange={() =>
                                        onToggle(line.setItemId)
                                    }
                                    aria-label={`Simuler l'achat de ${lineTitle(line)}`}
                                />
                            </td>
                            <td className="p-2">
                                <PriorityBadge priority={line.priority} />
                            </td>
                            <td className="p-2">
                                <Link
                                    href={`${show.url(line.setId)}${itemAnchor(line.setItemId)}`}
                                    className="font-medium underline-offset-4 hover:underline"
                                >
                                    {lineTitle(line)}
                                </Link>
                                {hasBudget && !line.affordable && (
                                    <span className="ml-2 text-xs text-red-600 dark:text-red-400">
                                        non finançable
                                    </span>
                                )}
                            </td>
                            <td className="p-2">
                                {line.setName}
                                <span className="block text-xs text-muted-foreground">
                                    {line.characterName}
                                </span>
                            </td>
                            <td className="p-2">
                                <Tag>{line.slotName}</Tag>
                            </td>
                            <td className="p-2 text-right">
                                {line.unpriced ? (
                                    <span className="text-xs text-muted-foreground">
                                        sans prix
                                    </span>
                                ) : (
                                    <KamasText value={line.estimatedPrice} />
                                )}
                            </td>
                            <td className="p-2 text-right">
                                <KamasText value={line.cumulativeCost} />
                            </td>
                            <td className="p-2 text-right">
                                <MarkBoughtDialog line={line} />
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
