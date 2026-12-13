import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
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
import { Label } from '@/components/ui/label';
import { describeGap, lineTitle } from '@/domain/purchases';
import type { PurchaseLine } from '@/domain/purchases';
import { formatKamas, parseKamas } from '@/domain/sets';
import { update } from '@/routes/items';

/** Asks the real price, marks the line as bought and tells how far it is from the estimate. */
export default function MarkBoughtDialog({ line }: { line: PurchaseLine }) {
    const [open, setOpen] = useState(false);
    const [text, setText] = useState(formatKamas(line.estimatedPrice));
    const [processing, setProcessing] = useState(false);
    const price = parseKamas(text);

    function submit() {
        if (price === null) {
            return;
        }

        setProcessing(true);
        router.patch(
            update.url(line.setItemId),
            { status: 'bought', purchase_price: price },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    toast.success(describeGap(price, line.estimatedPrice));
                    setOpen(false);
                },
                onError: (errors) =>
                    toast.error(
                        Object.values(errors)[0] ??
                            'Enregistrement impossible.',
                    ),
                onFinish: () => setProcessing(false),
            },
        );
    }

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                setOpen(next);

                if (next) {
                    setText(formatKamas(line.estimatedPrice));
                }
            }}
        >
            <DialogTrigger asChild>
                <Button size="sm" variant="secondary" data-test="mark-bought">
                    Marquer acheté
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Marquer comme acheté</DialogTitle>
                    <DialogDescription>
                        {lineTitle(line)} — {line.setName} ({line.characterName}
                        )
                    </DialogDescription>
                </DialogHeader>
                <div className="grid gap-2">
                    <Label htmlFor={`bought-price-${line.setItemId}`}>
                        Prix payé
                    </Label>
                    <Input
                        id={`bought-price-${line.setItemId}`}
                        value={text}
                        onChange={(event) => setText(event.target.value)}
                        onKeyDown={(event) => event.key === 'Enter' && submit()}
                        aria-invalid={text.trim() !== '' && price === null}
                        placeholder="ex. 90k, 1 295 000 K"
                        autoFocus
                    />
                    {price !== null && (
                        <p className="text-xs text-muted-foreground">
                            {describeGap(price, line.estimatedPrice)}
                        </p>
                    )}
                </div>
                <DialogFooter className="gap-2">
                    <DialogClose asChild>
                        <Button variant="secondary" type="button">
                            Annuler
                        </Button>
                    </DialogClose>
                    <Button
                        onClick={submit}
                        disabled={price === null || processing}
                    >
                        Enregistrer l&apos;achat
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
