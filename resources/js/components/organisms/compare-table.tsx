import { Link } from '@inertiajs/react';
import { X } from 'lucide-react';
import ItemImage from '@/components/atoms/item-image';
import LevelBadge from '@/components/atoms/level-badge';
import AddToSetMenu from '@/components/organisms/add-to-set-menu';
import { Button } from '@/components/ui/button';
import { isBestValue } from '@/domain/catalog';
import type {
    CompareItem,
    CompareRow,
    CompareWeaponRow,
    MySet,
} from '@/domain/catalog';
import { cn } from '@/lib/utils';
import { show } from '@/routes/catalog';

export default function CompareTable({
    items,
    rows,
    weapon,
    mySets,
    canRemove,
    onRemove,
}: {
    items: CompareItem[];
    rows: CompareRow[];
    weapon: CompareWeaponRow[];
    mySets: MySet[];
    canRemove: boolean;
    onRemove: (id: number) => void;
}) {
    return (
        <div className="space-y-3">
            <p className="text-xs text-muted-foreground">
                <span className="mr-1 inline-block size-2.5 rounded-full bg-green-500 align-middle" />
                meilleure valeur (la plus élevée) pour chaque caractéristique
            </p>

            <div className="overflow-x-auto rounded-xl border">
                <table className="w-full min-w-xl text-sm">
                    <thead>
                        <tr className="align-top">
                            <th className="w-44 px-3 py-3 text-left text-xs font-medium text-muted-foreground">
                                Items
                            </th>
                            {items.map((item) => (
                                <th
                                    key={item.id}
                                    className="px-3 py-3 text-left font-normal"
                                >
                                    <div className="space-y-2">
                                        <div className="flex items-start gap-2">
                                            <ItemImage
                                                src={item.imageUrl}
                                                alt={item.name}
                                                className="size-12"
                                            />
                                            <div className="min-w-0 flex-1">
                                                <Link
                                                    href={show(item.id)}
                                                    className="font-medium hover:underline"
                                                >
                                                    {item.name}
                                                </Link>
                                                <div className="mt-1">
                                                    <LevelBadge
                                                        level={item.level}
                                                    />
                                                </div>
                                                <p className="mt-1 text-xs text-muted-foreground">
                                                    {[item.type, item.setName]
                                                        .filter(Boolean)
                                                        .join(' · ')}
                                                </p>
                                            </div>
                                            {canRemove && (
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label={`Retirer ${item.name}`}
                                                    onClick={() =>
                                                        onRemove(item.id)
                                                    }
                                                >
                                                    <X />
                                                </Button>
                                            )}
                                        </div>
                                        <AddToSetMenu
                                            kind="item"
                                            id={item.id}
                                            mySets={mySets}
                                            label="Ajouter"
                                        />
                                    </div>
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {weapon.map((row) => (
                            <tr key={row.label} className="border-t">
                                <th className="px-3 py-2 text-left text-xs font-medium">
                                    {row.label}
                                </th>
                                {row.values.map((value, column) => (
                                    <td key={column} className="px-3 py-2">
                                        {value ?? (
                                            <span className="text-muted-foreground">
                                                —
                                            </span>
                                        )}
                                    </td>
                                ))}
                            </tr>
                        ))}
                        {rows.map((row) => (
                            <tr key={row.stat} className="border-t">
                                <th className="px-3 py-2 text-left text-xs font-medium">
                                    {row.stat}
                                </th>
                                {row.values.map((value, column) => (
                                    <td
                                        key={column}
                                        className={cn(
                                            'px-3 py-2',
                                            isBestValue(row, column) &&
                                                'bg-green-500/10 font-semibold text-green-700 dark:text-green-400',
                                        )}
                                        data-best={
                                            isBestValue(row, column)
                                                ? 'true'
                                                : undefined
                                        }
                                    >
                                        {value?.formatted ?? (
                                            <span className="text-muted-foreground">
                                                —
                                            </span>
                                        )}
                                    </td>
                                ))}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </div>
    );
}
