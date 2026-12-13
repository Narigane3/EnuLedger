import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import ProfitAmount from '@/components/atoms/profit-amount';
import KamasField from '@/components/molecules/kamas-field';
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
import { formatKamas, parseKamas } from '@/domain/sets';
import {
    estimateNet,
    estimateTax,
    firstError,
    priceUnitLabel,
} from '@/domain/trading';
import type { MarketOrder } from '@/domain/trading';
import { relist } from '@/routes/trading/orders';

/** Changes the price of an order on sale: a new listing, so a new tax is paid. */
export default function RelistDialog({
    order,
    taxRate,
}: {
    order: MarketOrder;
    taxRate: number;
}) {
    const [open, setOpen] = useState(false);
    const form = useForm({ lot_price: formatKamas(order.lotPrice) });
    const lotPrice = parseKamas(form.data.lot_price);
    const ready = lotPrice !== null && lotPrice !== order.lotPrice;

    function submit(event: React.FormEvent) {
        event.preventDefault();

        if (!ready) {
            return;
        }

        form.transform((data) => ({ lot_price: parseKamas(data.lot_price) }));
        form.patch(relist(order.id).url, {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Prix modifié (nouvelle mise en vente).');
                setOpen(false);
            },
            onError: (errors) => toast.error(firstError(errors)),
        });
    }

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                setOpen(next);

                if (next) {
                    form.setData('lot_price', formatKamas(order.lotPrice));
                }
            }}
        >
            <DialogTrigger asChild>
                <Button size="sm" variant="secondary" data-test="relist-order">
                    Modifier le prix
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-md">
                <form onSubmit={submit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>
                            Modifier le prix de {order.itemName}
                        </DialogTitle>
                        <DialogDescription>
                            Changer le prix est une nouvelle mise en vente : une
                            nouvelle taxe est payée. Taxe déjà payée :{' '}
                            {formatKamas(order.taxPaid)}.
                        </DialogDescription>
                    </DialogHeader>

                    <KamasField
                        id="relist-lot-price"
                        label="Nouveau prix d’un lot"
                        value={form.data.lot_price}
                        onChange={(value) => form.setData('lot_price', value)}
                        error={form.errors.lot_price}
                        hint={
                            lotPrice !== null
                                ? priceUnitLabel(lotPrice, order.lotSize)
                                : undefined
                        }
                    />

                    {lotPrice !== null && ready && (
                        <dl className="space-y-1 rounded-lg border border-dashed bg-muted/40 p-3 text-sm">
                            <div className="flex justify-between">
                                <dt>Nouvelle taxe à payer</dt>
                                <dd className="tabular-nums">
                                    {formatKamas(
                                        estimateTax(
                                            lotPrice,
                                            order.lots,
                                            taxRate,
                                        ),
                                    )}
                                </dd>
                            </div>
                            <div className="flex justify-between italic">
                                <dt>
                                    Net théorique (taxes cumulées comprises)
                                </dt>
                                <dd>
                                    <ProfitAmount
                                        net={
                                            estimateNet(
                                                lotPrice,
                                                order.lots,
                                                order.lotSize,
                                                order.unitCost,
                                                taxRate,
                                            ) - order.taxPaid
                                        }
                                    />
                                </dd>
                            </div>
                        </dl>
                    )}

                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button variant="secondary" type="button">
                                Annuler
                            </Button>
                        </DialogClose>
                        <Button disabled={!ready || form.processing}>
                            Remettre en vente
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
