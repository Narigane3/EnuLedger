import { Link } from '@inertiajs/react';
import IncompleteBadge from '@/components/atoms/incomplete-badge';
import ItemImage from '@/components/atoms/item-image';
import KamasText from '@/components/atoms/kamas-text';
import PlanStatusBadge from '@/components/atoms/plan-status-badge';
import VerdictLight from '@/components/atoms/verdict-light';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/domain/production';
import type { PlanSummary } from '@/domain/production';
import { index as recipesIndex } from '@/routes/production/recipes';
import { show } from '@/routes/production/plans';

export default function PlanList({ plans }: { plans: PlanSummary[] }) {
    if (plans.length === 0) {
        return (
            <div className="flex flex-col items-center gap-3 rounded-xl border border-dashed p-8 text-center">
                <p className="text-muted-foreground">
                    Aucun plan de production pour l'instant.
                </p>
                <Button asChild>
                    <Link href={recipesIndex()}>Parcourir les recettes</Link>
                </Button>
            </div>
        );
    }

    return (
        <div className="overflow-x-auto rounded-xl border">
            <table className="w-full min-w-[40rem] text-sm">
                <thead className="bg-muted/50 text-left text-xs text-muted-foreground">
                    <tr>
                        <th className="px-3 py-2">Objet</th>
                        <th className="px-3 py-2">Serveur</th>
                        <th className="px-3 py-2 text-right">Quantité</th>
                        <th className="px-3 py-2 text-right">Coût unitaire</th>
                        <th className="px-3 py-2 text-right">Prix attendu</th>
                        <th className="px-3 py-2">Rentabilité</th>
                        <th className="px-3 py-2">État</th>
                        <th className="px-3 py-2">Mis à jour</th>
                    </tr>
                </thead>
                <tbody>
                    {plans.map((plan) => (
                        <tr key={plan.id} className="border-t">
                            <td className="px-3 py-2">
                                <Link
                                    href={show(plan.id)}
                                    className="flex items-center gap-2 hover:underline"
                                >
                                    <ItemImage
                                        src={plan.imageUrl}
                                        alt={plan.name}
                                        className="size-8"
                                    />
                                    {plan.name}
                                </Link>
                            </td>
                            <td className="px-3 py-2">{plan.serverName}</td>
                            <td className="px-3 py-2 text-right tabular-nums">
                                {plan.quantity.toLocaleString('fr-FR')}
                            </td>
                            <td className="px-3 py-2 text-right">
                                <KamasText value={plan.unitCost} />{' '}
                                {plan.incomplete && <IncompleteBadge />}
                            </td>
                            <td className="px-3 py-2 text-right">
                                <KamasText value={plan.expectedUnitPrice} />
                            </td>
                            <td className="px-3 py-2">
                                <VerdictLight verdict={plan.verdict} />
                            </td>
                            <td className="px-3 py-2">
                                <PlanStatusBadge status={plan.status} />
                            </td>
                            <td className="px-3 py-2 text-muted-foreground">
                                {formatDate(plan.updatedAt)}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
