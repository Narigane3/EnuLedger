import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import ItemPicker from '@/components/molecules/item-picker';
import KamasField from '@/components/molecules/kamas-field';
import LotSizeSelect from '@/components/molecules/lot-size-select';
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
import { parseKamas } from '@/domain/sets';
import { fieldError, firstError, priceUnitLabel } from '@/domain/trading';
import type { PickedItem, TradedItem } from '@/domain/trading';
import { store } from '@/routes/trading/prices';

/** Quick price survey ("what does it cost on the HDV right now?"). `item` fixes the object. */
export default function PriceObservationDialog({
    serverId,
    item,
    label = 'Relevé de prix',
    variant = 'secondary',
}: {
    serverId: number | null;
    item?: TradedItem;
    label?: string;
    variant?: 'default' | 'secondary';
}) {
    const [open, setOpen] = useState(false);
    const [picked, setPicked] = useState<PickedItem>({
        catalogItemId: item?.catalogItemId ?? null,
        name: item?.itemName ?? '',
    });
    const form = useForm({ lot_size: '1', lot_price: '' });
    const lotPrice = parseKamas(form.data.lot_price);
    const ready =
        serverId !== null && picked.name.trim() !== '' && lotPrice !== null;

    function submit(event: React.FormEvent) {
        event.preventDefault();

        if (!ready) {
            return;
        }

        form.transform((data) => ({
            server_id: serverId,
            catalog_item_id: picked.catalogItemId,
            item_name: picked.name.trim(),
            lot_size: Number(data.lot_size),
            lot_price: parseKamas(data.lot_price),
        }));
        form.post(store().url, {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Prix relevé.');
                setOpen(false);
                form.reset();

                if (!item) {
                    setPicked({ catalogItemId: null, name: '' });
                }
            },
            onError: (errors) => toast.error(firstError(errors)),
        });
    }

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button
                    variant={variant}
                    disabled={serverId === null}
                    data-test="new-price"
                >
                    {label}
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-md">
                <form onSubmit={submit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>Relever un prix</DialogTitle>
                        <DialogDescription>
                            Le prix est daté et rattaché au serveur courant.
                            Aucun prix n’est supposé exact : il alimente
                            l’historique et les calculs de rentabilité.
                        </DialogDescription>
                    </DialogHeader>

                    {item ? (
                        <p className="text-sm font-medium">{item.itemName}</p>
                    ) : (
                        <ItemPicker
                            id="price-item"
                            value={picked}
                            onChange={setPicked}
                            error={fieldError(
                                form.errors,
                                'item_name',
                                'catalog_item_id',
                            )}
                        />
                    )}

                    <LotSizeSelect
                        id="price-lot-size"
                        value={form.data.lot_size}
                        onChange={(value) => form.setData('lot_size', value)}
                        error={form.errors.lot_size}
                    />
                    <KamasField
                        id="price-lot-price"
                        label="Prix d’un lot"
                        value={form.data.lot_price}
                        onChange={(value) => form.setData('lot_price', value)}
                        error={form.errors.lot_price}
                        hint={
                            lotPrice !== null
                                ? priceUnitLabel(
                                      lotPrice,
                                      Number(form.data.lot_size),
                                  )
                                : undefined
                        }
                    />

                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button variant="secondary" type="button">
                                Annuler
                            </Button>
                        </DialogClose>
                        <Button disabled={!ready || form.processing}>
                            Enregistrer
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
