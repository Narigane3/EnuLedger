import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectLabel,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    groupTargetsByCharacter,
    NO_TRANSFER_TARGET_MESSAGE,
    TRANSFER_EXPLANATION,
    transferItem,
} from '@/domain/sets';
import type { SetItem, TransferTarget } from '@/domain/sets';

export default function TransferItemDialog({
    item,
    targets,
    onClose,
}: {
    item: SetItem | null;
    targets: TransferTarget[];
    onClose: () => void;
}) {
    const [targetId, setTargetId] = useState<string>('');
    const [processing, setProcessing] = useState(false);

    function close() {
        setTargetId('');
        setProcessing(false);
        onClose();
    }

    function submit() {
        if (!item || targetId === '') {
            return;
        }

        setProcessing(true);
        transferItem(item.id, Number(targetId), close);
        // On a server error the dialog stays open so the target can be changed.
        window.setTimeout(() => setProcessing(false), 1500);
    }

    return (
        <Dialog open={item !== null} onOpenChange={(open) => !open && close()}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        Transférer {item?.name ?? item?.slot.name}
                    </DialogTitle>
                    <DialogDescription>
                        {TRANSFER_EXPLANATION}
                    </DialogDescription>
                </DialogHeader>

                {targets.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {NO_TRANSFER_TARGET_MESSAGE}
                    </p>
                ) : (
                    <Select value={targetId} onValueChange={setTargetId}>
                        <SelectTrigger
                            className="w-full"
                            aria-label="Ensemble de destination"
                        >
                            <SelectValue placeholder="Choisir l'ensemble de destination" />
                        </SelectTrigger>
                        <SelectContent>
                            {groupTargetsByCharacter(targets).map((group) => (
                                <SelectGroup key={group.characterId}>
                                    <SelectLabel>
                                        {group.characterName}
                                    </SelectLabel>
                                    {group.targets.map((target) => (
                                        <SelectItem
                                            key={target.id}
                                            value={String(target.id)}
                                        >
                                            {target.name}
                                        </SelectItem>
                                    ))}
                                </SelectGroup>
                            ))}
                        </SelectContent>
                    </Select>
                )}

                <DialogFooter className="gap-2">
                    <Button variant="secondary" onClick={close}>
                        Annuler
                    </Button>
                    <Button
                        onClick={submit}
                        disabled={
                            processing ||
                            targets.length === 0 ||
                            targetId === ''
                        }
                        data-test="confirm-transfer"
                    >
                        Transférer
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
