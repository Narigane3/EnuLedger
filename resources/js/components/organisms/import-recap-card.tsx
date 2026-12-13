import { CircleAlert, CircleCheck } from 'lucide-react';
import KamasText from '@/components/atoms/kamas-text';
import NetAmount from '@/components/atoms/net-amount';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { allMatch } from '@/domain/import';
import type { ImportTotals, SheetComparisonRow } from '@/domain/import';
import { cn } from '@/lib/utils';

/** Local estimate before the import, and the comparison with the totals written in the sheet. */
export default function ImportRecapCard({
    estimate,
    comparison,
    summary,
}: {
    estimate: ImportTotals;
    comparison: SheetComparisonRow[];
    summary: string;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex flex-wrap items-baseline justify-between gap-2">
                    <span>Estimation avant import</span>
                    <span className="text-sm font-normal text-muted-foreground">
                        {summary}
                    </span>
                </CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
                <dl className="grid gap-3 sm:grid-cols-3">
                    <div>
                        <dt className="text-xs text-muted-foreground">
                            Total investi
                        </dt>
                        <dd className="font-semibold">
                            <KamasText value={estimate.invested} />
                        </dd>
                    </div>
                    <div>
                        <dt className="text-xs text-muted-foreground">
                            Total revendu
                        </dt>
                        <dd className="font-semibold">
                            <KamasText value={estimate.resale} />
                        </dd>
                    </div>
                    <div>
                        <dt className="text-xs text-muted-foreground">
                            Coût net
                        </dt>
                        <dd>
                            <NetAmount netCost={estimate.netCost} />
                        </dd>
                    </div>
                </dl>
                <p className="text-xs text-muted-foreground">
                    Les totaux réels sont calculés par le bilan économique une
                    fois l&apos;ensemble importé.
                </p>

                {comparison.length > 0 && (
                    <div
                        className={cn(
                            'space-y-2 rounded-lg border p-3 text-sm',
                            allMatch(comparison)
                                ? 'border-green-300 bg-green-50 dark:border-green-900 dark:bg-green-950/40'
                                : 'border-amber-300 bg-amber-50 dark:border-amber-900 dark:bg-amber-950/40',
                        )}
                        data-test="sheet-comparison"
                    >
                        <p className="flex items-center gap-2 font-medium">
                            {allMatch(comparison) ? (
                                <>
                                    <CircleCheck className="size-4 text-green-600" />{' '}
                                    Les totaux concordent avec le tableur
                                </>
                            ) : (
                                <>
                                    <CircleAlert className="size-4 text-amber-600" />{' '}
                                    Écart avec les totaux du tableur
                                </>
                            )}
                        </p>
                        <ul className="space-y-1">
                            {comparison.map((row) => (
                                <li
                                    key={row.label}
                                    className="flex flex-wrap justify-between gap-2"
                                >
                                    <span>{row.label}</span>
                                    <span className="tabular-nums">
                                        tableur <KamasText value={row.sheet} />
                                        {' · '}
                                        import{' '}
                                        <KamasText value={row.computed} />
                                        {!row.matches && ' (écart)'}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
