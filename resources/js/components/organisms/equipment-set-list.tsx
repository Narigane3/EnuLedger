import { Link } from '@inertiajs/react';
import { Card, CardHeader, CardTitle } from '@/components/ui/card';
import type { EquipmentSet } from '@/domain/sets';
import { show } from '@/routes/sets';

export default function EquipmentSetList({ sets }: { sets: EquipmentSet[] }) {
    if (sets.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                Aucun ensemble pour ce personnage.
            </p>
        );
    }

    return (
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {sets.map((set) => (
                <Link
                    key={set.id}
                    href={show(set.id)}
                    prefetch
                    className="block"
                >
                    <Card className="transition-colors hover:bg-accent/40">
                        <CardHeader>
                            <CardTitle>{set.name}</CardTitle>
                        </CardHeader>
                    </Card>
                </Link>
            ))}
        </div>
    );
}
