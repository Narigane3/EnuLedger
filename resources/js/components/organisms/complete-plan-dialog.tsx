import { Hammer } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { completePlan, describeUnitCost } from '@/domain/production';
import type { Plan, PlanCost } from '@/domain/production';

export default function CompletePlanDialog({
    plan,
    cost,
}: {
    plan: Plan;
    cost: PlanCost;
}) {
    const crafted = plan.status === 'crafted';
    const disabled = crafted || cost.incomplete;

    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button disabled={disabled} data-test="complete-plan">
                    <Hammer /> Marquer comme fabriqué
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Marquer comme fabriqué ?</DialogTitle>
                    <DialogDescription>
                        Les ingrédients disponibles en stock sont consommés et{' '}
                        {plan.quantity.toLocaleString('fr-FR')} × «{' '}
                        {plan.item.name} » sont ajoutés à votre stock au coût
                        unitaire de {describeUnitCost(cost.unitCost)}. Cette
                        action ne peut pas être annulée depuis le plan.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter className="gap-2">
                    <DialogClose asChild>
                        <Button variant="secondary" type="button">
                            Annuler
                        </Button>
                    </DialogClose>
                    <DialogClose asChild>
                        <Button onClick={() => completePlan(plan.id)}>
                            Confirmer
                        </Button>
                    </DialogClose>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
