import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import FormField from '@/components/molecules/form-field';
import KamasField from '@/components/molecules/kamas-field';
import LotSizeSelect from '@/components/molecules/lot-size-select';
import ProfitAmount from '@/components/atoms/profit-amount';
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
import { Input } from '@/components/ui/input';
import { formatKamas, parseKamas } from '@/domain/sets';
import {
    describeLots,
    estimateNet,
    estimateTax,
    fieldError,
    firstError,
    priceUnitLabel,
} from '@/domain/trading';
import type { StockLine, TradingCharacter } from '@/domain/trading';
import { store } from '@/routes/trading/orders';

/** Puts units of the stock on sale: shows the tax to pay now and the theoretical net. */
export default function ListOrderDialog({
    stock,
    serverId,
    taxRate,
    characters,
}: {
    stock: StockLine;
    serverId: number;
    taxRate: number;
    characters: TradingCharacter[];
}) {
    const [open, setOpen] = useState(false);
    const form = useForm({ lots: '1', lot_size: '1', lot_price: '' });

    const lots = Number(form.data.lots);
    const lotSize = Number(form.data.lot_size);
    const lotPrice = parseKamas(form.data.lot_price);
    const maxLots = Math.floor(stock.quantity / lotSize);
    const ready = lotPrice !== null && lots >= 1 && lots <= maxLots;
    const character = characters.length === 1 ? characters[0] : null;

    function submit(event: React.FormEvent) {
        event.preventDefault();

        if (!ready) {
            return;
        }

        form.transform((data) => ({
            server_id: serverId,
            item_key: stock.itemKey,
            lots: Number(data.lots),
            lot_size: Number(data.lot_size),
            lot_price: parseKamas(data.lot_price),
            character_id: character?.id ?? null,
        }));
        form.post(store().url, {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Mis en vente.');
                setOpen(false);
                form.reset();
            },
            onError: (errors) => toast.error(firstError(errors)),
        });
    }

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button size="sm" data-test="list-order">
                    Mettre en vente
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-md">
                <form onSubmit={submit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>
                            Mettre {stock.itemName} en vente
                        </DialogTitle>
                        <DialogDescription>
                            En stock : {describeLots(stock.quantity, 1)} · prix
                            de revient moyen {formatKamas(stock.avgCost)}
                            l’unité. La taxe HDV de{' '}
                            {taxRate.toLocaleString('fr-FR')} % est payée tout
                            de suite, même si l’objet ne se vend pas.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <LotSizeSelect
                            id="list-lot-size"
                            value={form.data.lot_size}
                            onChange={(value) =>
                                form.setData('lot_size', value)
                            }
                            error={form.errors.lot_size}
                        />
                        <FormField
                            id="list-lots"
                            label={`Nombre de lots (max ${maxLots})`}
                            error={form.errors.lots}
                        >
                            <Input
                                id="list-lots"
                                type="number"
                                min={1}
                                max={Math.max(1, maxLots)}
                                value={form.data.lots}
                                onChange={(event) =>
                                    form.setData('lots', event.target.value)
                                }
                            />
                        </FormField>
                    </div>

                    <KamasField
                        id="list-lot-price"
                        label="Prix d’un lot"
                        value={form.data.lot_price}
                        onChange={(value) => form.setData('lot_price', value)}
                        error={fieldError(form.errors, 'lot_price', 'item_key')}
                        hint={
                            lotPrice !== null
                                ? priceUnitLabel(lotPrice, lotSize)
                                : undefined
                        }
                    />

                    {lotPrice !== null && ready && (
                        <dl className="space-y-1 rounded-lg border border-dashed bg-muted/40 p-3 text-sm">
                            <div className="flex justify-between">
                                <dt>Taxe à payer maintenant</dt>
                                <dd className="tabular-nums">
                                    {formatKamas(
                                        estimateTax(lotPrice, lots, taxRate),
                                    )}
                                </dd>
                            </div>
                            <div className="flex justify-between italic">
                                <dt>Net théorique si tout se vend</dt>
                                <dd>
                                    <ProfitAmount
                                        net={estimateNet(
                                            lotPrice,
                                            lots,
                                            lotSize,
                                            stock.avgCost,
                                            taxRate,
                                        )}
                                    />
                                </dd>
                            </div>
                        </dl>
                    )}
                    {lots > maxLots && (
                        <p className="text-sm text-red-600 dark:text-red-400">
                            Stock insuffisant pour {lots} lot
                            {lots > 1 ? 's' : ''}.
                        </p>
                    )}

                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button variant="secondary" type="button">
                                Annuler
                            </Button>
                        </DialogClose>
                        <Button disabled={!ready || form.processing}>
                            Mettre en vente
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
