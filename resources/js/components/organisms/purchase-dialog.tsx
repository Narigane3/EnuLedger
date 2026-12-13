import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import FormField from '@/components/molecules/form-field';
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
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { parseKamas } from '@/domain/sets';
import {
    PURCHASE_SOURCES,
    describeLots,
    fieldError,
    firstError,
    priceUnitLabel,
} from '@/domain/trading';
import type { PickedItem, TradingCharacter } from '@/domain/trading';
import { store } from '@/routes/trading/purchases';

const NO_CHARACTER = 'none';

/** Records units bought (or crafted / harvested) into the stock of the current server. */
export default function PurchaseDialog({
    serverId,
    characters,
}: {
    serverId: number | null;
    characters: TradingCharacter[];
}) {
    const [open, setOpen] = useState(false);
    const [item, setItem] = useState<PickedItem>({
        catalogItemId: null,
        name: '',
    });
    const form = useForm({
        lots: '1',
        lot_size: '1',
        lot_price: '',
        character_id: NO_CHARACTER,
        source: 'hdv',
    });

    const lots = Number(form.data.lots);
    const lotSize = Number(form.data.lot_size);
    const lotPrice = parseKamas(form.data.lot_price);
    const ready =
        serverId !== null &&
        item.name.trim() !== '' &&
        lots >= 1 &&
        lotPrice !== null;

    function submit(event: React.FormEvent) {
        event.preventDefault();

        if (!ready) {
            return;
        }

        form.transform((data) => ({
            server_id: serverId,
            catalog_item_id: item.catalogItemId,
            item_name: item.name.trim(),
            lots: Number(data.lots),
            lot_size: Number(data.lot_size),
            lot_price: parseKamas(data.lot_price),
            character_id:
                data.character_id === NO_CHARACTER
                    ? null
                    : Number(data.character_id),
            source: data.source,
        }));
        form.post(store().url, {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Achat enregistré dans le stock.');
                setOpen(false);
                setItem({ catalogItemId: null, name: '' });
                form.reset();
            },
            onError: (errors) => toast.error(firstError(errors)),
        });
    }

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button disabled={serverId === null} data-test="new-purchase">
                    Nouvel achat
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-lg">
                <form onSubmit={submit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>Nouvel achat</DialogTitle>
                        <DialogDescription>
                            Les unités entrent dans le stock avec leur prix de
                            revient. Une récolte peut être saisie à 0 K.
                        </DialogDescription>
                    </DialogHeader>

                    <ItemPicker
                        id="purchase-item"
                        value={item}
                        onChange={setItem}
                        error={fieldError(
                            form.errors,
                            'item_name',
                            'catalog_item_id',
                        )}
                    />

                    <div className="grid gap-4 sm:grid-cols-2">
                        <FormField
                            id="purchase-lots"
                            label="Nombre de lots"
                            error={form.errors.lots}
                        >
                            <Input
                                id="purchase-lots"
                                type="number"
                                min={1}
                                value={form.data.lots}
                                onChange={(event) =>
                                    form.setData('lots', event.target.value)
                                }
                            />
                        </FormField>
                        <LotSizeSelect
                            id="purchase-lot-size"
                            value={form.data.lot_size}
                            onChange={(value) =>
                                form.setData('lot_size', value)
                            }
                            error={form.errors.lot_size}
                        />
                    </div>

                    <KamasField
                        id="purchase-lot-price"
                        label="Prix d’un lot"
                        value={form.data.lot_price}
                        onChange={(value) => form.setData('lot_price', value)}
                        error={form.errors.lot_price}
                        hint={
                            lotPrice !== null
                                ? `${priceUnitLabel(lotPrice, lotSize)} — ${describeLots(lots || 0, lotSize)}`
                                : undefined
                        }
                    />

                    <div className="grid gap-4 sm:grid-cols-2">
                        <FormField
                            id="purchase-source"
                            label="Origine"
                            error={form.errors.source}
                        >
                            <Select
                                value={form.data.source}
                                onValueChange={(value) =>
                                    form.setData('source', value)
                                }
                            >
                                <SelectTrigger
                                    id="purchase-source"
                                    className="w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {PURCHASE_SOURCES.map((source) => (
                                        <SelectItem
                                            key={source.value}
                                            value={source.value}
                                        >
                                            {source.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </FormField>
                        <FormField
                            id="purchase-character"
                            label="Personnage (facultatif)"
                            error={form.errors.character_id}
                        >
                            <Select
                                value={form.data.character_id}
                                onValueChange={(value) =>
                                    form.setData('character_id', value)
                                }
                            >
                                <SelectTrigger
                                    id="purchase-character"
                                    className="w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={NO_CHARACTER}>
                                        Aucun
                                    </SelectItem>
                                    {characters.map((character) => (
                                        <SelectItem
                                            key={character.id}
                                            value={String(character.id)}
                                        >
                                            {character.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </FormField>
                    </div>

                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button variant="secondary" type="button">
                                Annuler
                            </Button>
                        </DialogClose>
                        <Button disabled={!ready || form.processing}>
                            Enregistrer l’achat
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
