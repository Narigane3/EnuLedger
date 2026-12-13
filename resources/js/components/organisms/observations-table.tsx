import { formatKamas } from '@/domain/sets';
import { formatDate, sourceLabel } from '@/domain/trading';
import type { PriceObservation } from '@/domain/trading';

export default function ObservationsTable({
    observations,
}: {
    observations: PriceObservation[];
}) {
    if (observations.length === 0) {
        return null;
    }

    return (
        <div className="overflow-x-auto rounded-lg border">
            <table className="w-full text-sm">
                <thead className="bg-muted/50 text-left text-xs text-muted-foreground">
                    <tr>
                        <th className="p-2">Date</th>
                        <th className="p-2 text-right">Lot</th>
                        <th className="p-2 text-right">Prix du lot</th>
                        <th className="p-2 text-right">Prix à l’unité</th>
                        <th className="p-2">Origine</th>
                    </tr>
                </thead>
                <tbody>
                    {observations.map((observation) => (
                        <tr key={observation.id} className="border-t">
                            <td className="p-2 tabular-nums">
                                {formatDate(observation.observedAt)}
                            </td>
                            <td className="p-2 text-right tabular-nums">
                                {observation.lotSize.toLocaleString('fr-FR')}
                            </td>
                            <td className="p-2 text-right tabular-nums">
                                {formatKamas(observation.lotPrice)}
                            </td>
                            <td className="p-2 text-right tabular-nums">
                                {formatKamas(observation.unitPrice)}
                            </td>
                            <td className="p-2 text-muted-foreground">
                                {sourceLabel(observation.source)}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
