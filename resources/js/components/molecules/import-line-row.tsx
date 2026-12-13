import { X } from 'lucide-react';
import SlotLabel from '@/components/atoms/slot-label';
import CatalogMatchChip from '@/components/molecules/catalog-match-chip';
import ImportStatusSelect from '@/components/molecules/import-status-select';
import KamasInput from '@/components/molecules/kamas-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { ImportDraftLine, ImportStatusOption } from '@/domain/import';

export default function ImportLineRow({
    line,
    statuses,
    messages,
    onChange,
    onToggleLink,
    onRemove,
}: {
    line: ImportDraftLine;
    statuses: ImportStatusOption[];
    messages: string[];
    onChange: (changes: Partial<ImportDraftLine>) => void;
    onToggleLink: () => void;
    onRemove: () => void;
}) {
    const problems = [...line.warnings, ...messages];

    return (
        <tr className="border-b align-top" data-test="import-line">
            <td className="px-2 py-3">
                <SlotLabel line={line} />
            </td>
            <td className="px-2 py-3">
                <div className="space-y-1">
                    <Input
                        value={line.name ?? ''}
                        onChange={(event) =>
                            onChange({ name: event.target.value })
                        }
                        aria-label="Nom de l'item"
                        placeholder="Emplacement vide"
                        className="h-8 min-w-48"
                    />
                    <CatalogMatchChip line={line} onToggle={onToggleLink} />
                </div>
            </td>
            <td className="px-2 py-3">
                <KamasInput
                    value={line.purchasePrice}
                    onCommit={(value) => onChange({ purchasePrice: value })}
                    label="Prix d'achat"
                />
            </td>
            <td className="px-2 py-3">
                <KamasInput
                    value={line.salePrice}
                    onCommit={(value) => onChange({ salePrice: value })}
                    label="Prix de revente"
                />
            </td>
            <td className="px-2 py-3">
                <ImportStatusSelect
                    value={line.status}
                    options={statuses}
                    onChange={(status) => onChange({ status })}
                />
            </td>
            <td className="px-2 py-3">
                {problems.length > 0 && (
                    <ul className="space-y-1 text-xs text-amber-700 dark:text-amber-300">
                        {problems.map((problem) => (
                            <li key={problem}>{problem}</li>
                        ))}
                    </ul>
                )}
            </td>
            <td className="px-2 py-3 text-right">
                <Button
                    type="button"
                    size="icon"
                    variant="ghost"
                    onClick={onRemove}
                    aria-label="Retirer la ligne"
                    data-test="remove-import-line"
                >
                    <X />
                </Button>
            </td>
        </tr>
    );
}
