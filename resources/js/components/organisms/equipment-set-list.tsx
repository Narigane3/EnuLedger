import { Link } from '@inertiajs/react';
import LedgerInline from '@/components/molecules/ledger-inline';
import SetCompareToggle from '@/components/molecules/set-compare-toggle';
import SetCompareBar from '@/components/organisms/set-compare-bar';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { findSetLedger } from '@/domain/ledger';
import type { SetLedger } from '@/domain/ledger';
import type { EquipmentSet } from '@/domain/sets';
import { show } from '@/routes/sets';

export default function EquipmentSetList({
    sets,
    setLedgers = [],
}: {
    sets: EquipmentSet[];
    setLedgers?: SetLedger[];
}) {
    if (sets.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                Aucun ensemble pour ce personnage.
            </p>
        );
    }

    return (
        <div className="space-y-4">
            <SetCompareBar />
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {sets.map((set) => {
                    const ledger = findSetLedger(setLedgers, set.id);

                    return (
                        <div key={set.id} className="space-y-2">
                            <Link
                                href={show(set.id)}
                                prefetch
                                className="block"
                            >
                                <Card className="transition-colors hover:bg-accent/40">
                                    <CardHeader>
                                        <CardTitle>{set.name}</CardTitle>
                                    </CardHeader>
                                    {ledger && (
                                        <CardContent>
                                            <LedgerInline ledger={ledger} />
                                        </CardContent>
                                    )}
                                </Card>
                            </Link>
                            <SetCompareToggle id={set.id} name={set.name} />
                        </div>
                    );
                })}
            </div>
        </div>
    );
}
