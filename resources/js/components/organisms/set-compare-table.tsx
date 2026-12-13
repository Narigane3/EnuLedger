import { Link } from '@inertiajs/react';
import { X } from 'lucide-react';
import NetAmount from '@/components/atoms/net-amount';
import { Button } from '@/components/ui/button';
import {
    differenceFromFirst,
    formatSigned,
    groupRows,
    isBestSetValue,
} from '@/domain/stats';
import type { CompareSetRow, CompareSetSummary } from '@/domain/stats';
import { cn } from '@/lib/utils';
import { show } from '@/routes/sets';

/** Sets side by side: summary, then the totals by stat, best values highlighted, gap versus the first column. */
export default function SetCompareTable({
    sets,
    rows,
    canRemove,
    onRemove,
}: {
    sets: CompareSetSummary[];
    rows: CompareSetRow[];
    canRemove: boolean;
    onRemove: (id: number) => void;
}) {
    return (
        <div className="space-y-3">
            <p className="text-xs text-muted-foreground">
                <span className="mr-1 inline-block size-2.5 rounded-full bg-green-500 align-middle" />
                meilleure valeur · l&apos;écart est calculé par rapport à la
                première colonne
            </p>

            <div className="overflow-x-auto rounded-xl border">
                <table
                    className="w-full min-w-xl text-sm"
                    data-test="set-compare"
                >
                    <thead>
                        <tr className="align-top">
                            <th className="w-44 px-3 py-3 text-left text-xs font-medium text-muted-foreground">
                                Ensembles
                            </th>
                            {sets.map((set) => (
                                <th
                                    key={set.id}
                                    className="px-3 py-3 text-left font-normal"
                                >
                                    <div className="flex items-start justify-between gap-2">
                                        <div>
                                            <Link
                                                href={show(set.id)}
                                                className="font-medium hover:underline"
                                            >
                                                {set.name}
                                            </Link>
                                            <p className="text-xs text-muted-foreground">
                                                {set.characterName} ·{' '}
                                                {set.serverName}
                                            </p>
                                        </div>
                                        {canRemove && (
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Retirer ${set.name}`}
                                                onClick={() => onRemove(set.id)}
                                            >
                                                <X />
                                            </Button>
                                        )}
                                    </div>
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        <tr className="border-t">
                            <th className="px-3 py-2 text-left text-xs font-medium">
                                Niveau requis
                            </th>
                            {sets.map((set) => (
                                <td key={set.id} className="px-3 py-2">
                                    {set.requiredLevel}
                                    {set.referenceLevel !==
                                        set.requiredLevel && (
                                        <span className="ml-1 text-xs text-muted-foreground">
                                            (réf. {set.referenceLevel})
                                        </span>
                                    )}
                                </td>
                            ))}
                        </tr>
                        <tr className="border-t">
                            <th className="px-3 py-2 text-left text-xs font-medium">
                                Contraintes non respectées
                            </th>
                            {sets.map((set) => (
                                <td
                                    key={set.id}
                                    className={cn(
                                        'px-3 py-2',
                                        set.failing > 0 &&
                                            'text-red-600 dark:text-red-400',
                                    )}
                                >
                                    {set.failing}
                                </td>
                            ))}
                        </tr>
                        <tr className="border-t">
                            <th className="px-3 py-2 text-left text-xs font-medium">
                                Coût net
                            </th>
                            {sets.map((set) => (
                                <td key={set.id} className="px-3 py-2">
                                    <NetAmount netCost={set.netCost} />
                                </td>
                            ))}
                        </tr>
                        <tr className="border-t">
                            <th className="px-3 py-2 text-left align-top text-xs font-medium">
                                Panoplies actives
                            </th>
                            {sets.map((set) => (
                                <td
                                    key={set.id}
                                    className="px-3 py-2 align-top"
                                >
                                    {set.panoplies.length === 0 ? (
                                        <span className="text-muted-foreground">
                                            —
                                        </span>
                                    ) : (
                                        <ul className="space-y-0.5">
                                            {set.panoplies.map((panoplie) => (
                                                <li key={panoplie.name}>
                                                    {panoplie.name}{' '}
                                                    <span className="text-xs text-muted-foreground">
                                                        {panoplie.owned}/
                                                        {panoplie.total}
                                                        {panoplie.activeTier !==
                                                            null &&
                                                            ` · bonus ${panoplie.activeTier}`}
                                                    </span>
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                </td>
                            ))}
                        </tr>
                    </tbody>
                    {groupRows(rows).map((group) => (
                        <tbody key={group.key}>
                            <tr className="border-t bg-muted/30">
                                <th
                                    colSpan={sets.length + 1}
                                    className="px-3 py-1.5 text-left text-xs font-semibold"
                                >
                                    {group.label}
                                </th>
                            </tr>
                            {group.rows.map((row) => (
                                <tr
                                    key={row.stat}
                                    className="border-t"
                                    data-test="compare-row"
                                >
                                    <th
                                        scope="row"
                                        className="px-3 py-2 text-left font-normal"
                                    >
                                        {row.stat}
                                    </th>
                                    {sets.map((set, column) => {
                                        const best = isBestSetValue(
                                            row,
                                            column,
                                        );
                                        const diff = differenceFromFirst(
                                            row,
                                            column,
                                        );

                                        return (
                                            <td
                                                key={set.id}
                                                className={cn(
                                                    'px-3 py-2 tabular-nums',
                                                    best &&
                                                        'bg-green-50 font-semibold text-green-700 dark:bg-green-950/40 dark:text-green-300',
                                                )}
                                                data-best={best}
                                            >
                                                {row.values[column]}
                                                {diff !== null &&
                                                    diff !== 0 && (
                                                        <span className="ml-1 text-xs font-normal text-muted-foreground">
                                                            (
                                                            {formatSigned(diff)}
                                                            )
                                                        </span>
                                                    )}
                                            </td>
                                        );
                                    })}
                                </tr>
                            ))}
                        </tbody>
                    ))}
                </table>
            </div>
        </div>
    );
}
