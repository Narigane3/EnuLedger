import { Head } from '@inertiajs/react';
import ItemImage from '@/components/atoms/item-image';
import LevelBadge from '@/components/atoms/level-badge';
import PlanStatusBadge from '@/components/atoms/plan-status-badge';
import Tag from '@/components/atoms/tag';
import ConfirmDialog from '@/components/molecules/confirm-dialog';
import CompletePlanDialog from '@/components/organisms/complete-plan-dialog';
import PlanCostSummary from '@/components/organisms/plan-cost-summary';
import PlanForm from '@/components/organisms/plan-form';
import PlanLinesTable from '@/components/organisms/plan-lines-table';
import ProfitabilityPanel from '@/components/organisms/profitability-panel';
import { deletePlan } from '@/domain/production';
import type { Plan, PlanCost, PlanLine, Reference } from '@/domain/production';
import type { Profitability } from '@/domain/profitability';
import { index } from '@/routes/production';
import { show } from '@/routes/production/plans';

type Props = {
    plan: Plan;
    lines: PlanLine[];
    cost: PlanCost;
    profitability?: Profitability | null;
    servers: Reference[];
};

export default function ProductionPlan({
    plan,
    lines,
    cost,
    profitability = null,
    servers,
}: Props) {
    return (
        <>
            <Head title={`Plan : ${plan.item.name}`} />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="flex items-center gap-3">
                        <ItemImage
                            src={plan.item.imageUrl}
                            alt={plan.item.name}
                            className="size-14"
                        />
                        <div className="space-y-1">
                            <h1 className="text-xl font-semibold tracking-tight">
                                {plan.item.name}
                            </h1>
                            <div className="flex flex-wrap items-center gap-1">
                                <LevelBadge level={plan.item.level} />
                                {plan.item.profession && (
                                    <Tag>{plan.item.profession}</Tag>
                                )}
                                <PlanStatusBadge status={plan.status} />
                            </div>
                        </div>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <CompletePlanDialog plan={plan} cost={cost} />
                        <ConfirmDialog
                            title="Supprimer ce plan ?"
                            description="Le plan et ses réglages seront supprimés. Votre stock et vos relevés de prix ne changent pas."
                            onConfirm={() => deletePlan(plan.id)}
                        >
                            Supprimer
                        </ConfirmDialog>
                    </div>
                </div>

                <PlanForm plan={plan} servers={servers} />

                <PlanCostSummary cost={cost} serverId={plan.serverId} />

                <ProfitabilityPanel profitability={profitability} />

                <section className="space-y-3">
                    <h2 className="text-base font-semibold">Ingrédients</h2>
                    <PlanLinesTable
                        planId={plan.id}
                        lines={lines}
                        locked={plan.status === 'crafted'}
                    />
                </section>
            </div>
        </>
    );
}

ProductionPlan.layout = (props: { plan: Plan }) => ({
    breadcrumbs: [
        { title: 'Production', href: index() },
        { title: props.plan.item.name, href: show(props.plan.id) },
    ],
});
