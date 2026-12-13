import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import ConfirmDialog from '@/components/molecules/confirm-dialog';
import RelistDialog from '@/components/organisms/relist-dialog';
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
import { formatKamas } from '@/domain/sets';
import { describeProfit, firstError } from '@/domain/trading';
import type { MarketOrder } from '@/domain/trading';
import { sell, withdraw } from '@/routes/trading/orders';

function send(url: string, success: string): void {
    router.post(
        url,
        {},
        {
            preserveScroll: true,
            onSuccess: () => toast.success(success),
            onError: (errors) => toast.error(firstError(errors)),
        },
    );
}

/** Sold / change price / withdraw, for an order currently on sale. */
export default function OrderActions({
    order,
    taxRate,
}: {
    order: MarketOrder;
    taxRate: number;
}) {
    return (
        <div className="flex flex-wrap justify-end gap-2">
            <Dialog>
                <DialogTrigger asChild>
                    <Button size="sm" data-test="sell-order">
                        Vendu
                    </Button>
                </DialogTrigger>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Vente conclue ?</DialogTitle>
                        <DialogDescription>
                            {order.itemName} :{' '}
                            {formatKamas(order.theoreticalRevenue)} encaissés,
                            taxe de {formatKamas(order.taxPaid)} déjà payée. Net
                            réalisé : {describeProfit(order.theoreticalNet)}.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button variant="secondary" type="button">
                                Annuler
                            </Button>
                        </DialogClose>
                        <DialogClose asChild>
                            <Button
                                onClick={() =>
                                    send(
                                        sell(order.id).url,
                                        'Vente enregistrée.',
                                    )
                                }
                            >
                                Confirmer la vente
                            </Button>
                        </DialogClose>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <RelistDialog order={order} taxRate={taxRate} />

            <ConfirmDialog
                title="Retirer de la vente ?"
                description={`Les unités retournent en stock à leur prix de revient. La taxe déjà payée (${formatKamas(order.taxPaid)}) est perdue : elle reste comptée comme un coût.`}
                confirmLabel="Retirer"
                onConfirm={() =>
                    send(withdraw(order.id).url, 'Retiré de la vente.')
                }
            >
                Retirer
            </ConfirmDialog>
        </div>
    );
}
