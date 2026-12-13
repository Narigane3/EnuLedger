import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { isSetSelected, useSetCompareSelection } from '@/domain/stats';

/** "Comparer" checkbox of a set card: adds the set to the shared comparison selection. */
export default function SetCompareToggle({
    id,
    name,
}: {
    id: number;
    name: string;
}) {
    const { selection, toggle } = useSetCompareSelection();
    const inputId = `compare-set-${id}`;

    return (
        <div className="flex items-center gap-2">
            <Checkbox
                id={inputId}
                checked={isSetSelected(selection, id)}
                onCheckedChange={() => toggle({ id, name })}
                data-test="compare-set-toggle"
            />
            <Label htmlFor={inputId} className="text-xs font-normal">
                Comparer
            </Label>
        </div>
    );
}
