import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    BUDGET_DEBOUNCE_MS,
    setsFor,
    toQuery,
    withCharacter,
} from '@/domain/purchases';
import type {
    PurchaseFilters,
    PurchaseOptions,
    PurchaseSortOption,
} from '@/domain/purchases';
import { formatKamas, parseKamas } from '@/domain/sets';
import { index } from '@/routes/purchases';

const ALL = 'all';

function apply(filters: PurchaseFilters): void {
    router.get(
        index.url({ query: toQuery(filters) }),
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

export default function PurchaseFiltersBar({
    filters,
    options,
    sorts,
}: {
    filters: PurchaseFilters;
    options: PurchaseOptions;
    sorts: PurchaseSortOption[];
}) {
    const [budgetText, setBudgetText] = useState(formatKamas(filters.budget));
    const [invalid, setInvalid] = useState(false);
    const firstRender = useRef(true);

    // The budget is a simulation parameter: applied after a pause in typing, never stored.
    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;

            return;
        }

        const timer = setTimeout(() => {
            if (budgetText.trim() === '') {
                setInvalid(false);

                if (filters.budget !== null) {
                    apply({ ...filters, budget: null });
                }

                return;
            }

            const parsed = parseKamas(budgetText);

            if (parsed === null) {
                setInvalid(true);

                return;
            }

            setInvalid(false);

            if (parsed !== filters.budget) {
                apply({ ...filters, budget: parsed });
            }
        }, BUDGET_DEBOUNCE_MS);

        return () => clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [budgetText]);

    const sets = setsFor(filters, options);

    return (
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div className="grid gap-2">
                <Label htmlFor="purchase-character">Personnage</Label>
                <Select
                    value={
                        filters.character === null
                            ? ALL
                            : String(filters.character)
                    }
                    onValueChange={(value) =>
                        apply(
                            withCharacter(
                                filters,
                                value === ALL ? null : Number(value),
                                options,
                            ),
                        )
                    }
                >
                    <SelectTrigger id="purchase-character" className="w-full">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={ALL}>
                            Tous les personnages
                        </SelectItem>
                        {options.characters.map((character) => (
                            <SelectItem
                                key={character.id}
                                value={String(character.id)}
                            >
                                {character.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>

            <div className="grid gap-2">
                <Label htmlFor="purchase-set">Ensemble</Label>
                <Select
                    value={filters.set === null ? ALL : String(filters.set)}
                    onValueChange={(value) =>
                        apply({
                            ...filters,
                            set: value === ALL ? null : Number(value),
                        })
                    }
                >
                    <SelectTrigger id="purchase-set" className="w-full">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={ALL}>Tous les ensembles</SelectItem>
                        {sets.map((set) => (
                            <SelectItem key={set.id} value={String(set.id)}>
                                {set.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>

            <div className="grid gap-2">
                <Label htmlFor="purchase-sort">Tri</Label>
                <Select
                    value={filters.sort ?? sorts[0]?.value}
                    onValueChange={(value) =>
                        apply({ ...filters, sort: value })
                    }
                >
                    <SelectTrigger id="purchase-sort" className="w-full">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {sorts.map((sort) => (
                            <SelectItem key={sort.value} value={sort.value}>
                                {sort.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>

            <div className="grid gap-2">
                <Label htmlFor="purchase-budget">Budget de simulation</Label>
                <Input
                    id="purchase-budget"
                    value={budgetText}
                    onChange={(event) => setBudgetText(event.target.value)}
                    onBlur={() => {
                        const parsed = parseKamas(budgetText);

                        if (parsed !== null) {
                            setBudgetText(formatKamas(parsed));
                        }
                    }}
                    aria-invalid={invalid}
                    placeholder="ex. 500k, 1,2m"
                    inputMode="text"
                />
                <p className="text-xs text-muted-foreground">
                    Paramètre de simulation, non enregistré.
                </p>
            </div>
        </div>
    );
}
