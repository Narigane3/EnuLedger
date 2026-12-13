import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { isSelected, useCompareSelection } from '@/domain/catalog';

/** "Comparer" checkbox that adds the item to the shared comparison tray. */
export default function CompareToggle({
    id,
    name,
}: {
    id: number;
    name: string;
}) {
    const { selection, toggle } = useCompareSelection();
    const inputId = `compare-${id}`;

    return (
        <div className="flex items-center gap-2">
            <Checkbox
                id={inputId}
                checked={isSelected(selection, id)}
                onCheckedChange={() => toggle({ id, name })}
                data-test="compare-toggle"
            />
            <Label htmlFor={inputId} className="text-xs font-normal">
                Comparer
            </Label>
        </div>
    );
}
