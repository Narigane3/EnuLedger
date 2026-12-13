import ImportLineRow from '@/components/molecules/import-line-row';
import { lineErrors } from '@/domain/import';
import type { ImportDraftLine, ImportStatusOption } from '@/domain/import';

export default function ImportLinesTable({
    lines,
    statuses,
    errors,
    onChange,
    onToggleLink,
    onRemove,
}: {
    lines: ImportDraftLine[];
    statuses: ImportStatusOption[];
    errors: Record<string, string>;
    onChange: (key: string, changes: Partial<ImportDraftLine>) => void;
    onToggleLink: (key: string) => void;
    onRemove: (key: string) => void;
}) {
    if (lines.length === 0) {
        return (
            <p className="rounded-xl border border-dashed p-6 text-sm text-muted-foreground">
                Aucune ligne à importer. Revenez en arrière pour choisir un
                autre fichier.
            </p>
        );
    }

    return (
        <div className="overflow-x-auto rounded-xl border">
            <table className="w-full min-w-[56rem] text-left text-sm">
                <thead className="border-b bg-muted/40 text-xs text-muted-foreground">
                    <tr>
                        <th className="px-2 py-2 font-medium">Emplacement</th>
                        <th className="px-2 py-2 font-medium">Item</th>
                        <th className="px-2 py-2 font-medium">
                            Prix d&apos;achat
                        </th>
                        <th className="px-2 py-2 font-medium">Revente</th>
                        <th className="px-2 py-2 font-medium">Statut</th>
                        <th className="px-2 py-2 font-medium">Alertes</th>
                        <th className="px-2 py-2" />
                    </tr>
                </thead>
                <tbody>
                    {lines.map((line, index) => (
                        <ImportLineRow
                            key={line.key}
                            line={line}
                            statuses={statuses}
                            messages={lineErrors(errors, index)}
                            onChange={(changes) => onChange(line.key, changes)}
                            onToggleLink={() => onToggleLink(line.key)}
                            onRemove={() => onRemove(line.key)}
                        />
                    ))}
                </tbody>
            </table>
        </div>
    );
}
