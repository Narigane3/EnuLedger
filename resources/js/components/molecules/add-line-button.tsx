import { Plus } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { addLine } from '@/domain/sets';
import type { SlotInfo } from '@/domain/sets';

export default function AddLineButton({
    setId,
    slot,
}: {
    setId: number;
    slot: SlotInfo;
}) {
    return (
        <Button
            variant="ghost"
            size="sm"
            disabled={slot.free === 0}
            onClick={() => addLine(setId, slot.id)}
            title={
                slot.free === 0
                    ? `${slot.name} : maximum atteint`
                    : `${slot.free} emplacement(s) libre(s)`
            }
        >
            <Plus /> Ajouter
        </Button>
    );
}
