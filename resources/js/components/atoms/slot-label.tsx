import { TriangleAlert } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { describeSlot } from '@/domain/import';
import type { ImportDraftLine } from '@/domain/import';

/** Slot of an imported line, with a warning badge when the sheet label was not recognised. */
export default function SlotLabel({ line }: { line: ImportDraftLine }) {
    return (
        <div className="flex flex-col gap-1">
            <span className="text-sm font-medium">{describeSlot(line)}</span>
            <span className="text-xs text-muted-foreground">
                Tableur : {line.sourceLabel}
            </span>
            {line.slotSlug === null && (
                <Badge variant="destructive">
                    <TriangleAlert /> Emplacement non reconnu
                </Badge>
            )}
        </div>
    );
}
