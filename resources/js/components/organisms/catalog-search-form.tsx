import { Plus, RotateCcw, X } from 'lucide-react';
import StatFilterRow from '@/components/molecules/stat-filter-row';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    ANY_VALUE,
    LEVEL_MAX,
    LEVEL_MIN,
    MAX_STAT_FILTERS,
    countActiveFilters,
} from '@/domain/catalog';
import type {
    CatalogFilters,
    CatalogOptions,
    SelectedSet,
} from '@/domain/catalog';
import { useCatalogSearch } from '@/domain/catalog';

export default function CatalogSearchForm({
    filters,
    options,
    selectedSet,
}: {
    filters: CatalogFilters;
    options: CatalogOptions;
    selectedSet: SelectedSet | null;
}) {
    const search = useCatalogSearch(filters);
    const { state } = search;
    const activeCount = countActiveFilters(state);

    return (
        <form
            className="space-y-4"
            role="search"
            onSubmit={(event) => event.preventDefault()}
        >
            <div className="flex flex-wrap items-center gap-2">
                <Input
                    type="search"
                    className="min-w-60 flex-1"
                    placeholder="Rechercher un item par nom…"
                    aria-label="Rechercher un item"
                    value={state.q}
                    onChange={(event) => search.setQuery(event.target.value)}
                />
                <Select
                    value={state.sort ?? undefined}
                    onValueChange={(sort) => search.setSort(sort)}
                >
                    <SelectTrigger className="w-48" aria-label="Tri">
                        <SelectValue placeholder="Trier par…" />
                    </SelectTrigger>
                    <SelectContent>
                        {options.sorts.map((sort) => (
                            <SelectItem key={sort.value} value={sort.value}>
                                {sort.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>

            <div className="flex flex-wrap items-center gap-2">
                <Input
                    type="number"
                    inputMode="numeric"
                    className="w-28"
                    min={LEVEL_MIN}
                    max={LEVEL_MAX}
                    placeholder="Niveau min"
                    aria-label="Niveau minimum"
                    value={state.levelMin}
                    onChange={(event) => search.setLevelMin(event.target.value)}
                />
                <Input
                    type="number"
                    inputMode="numeric"
                    className="w-28"
                    min={LEVEL_MIN}
                    max={LEVEL_MAX}
                    placeholder="Niveau max"
                    aria-label="Niveau maximum"
                    value={state.levelMax}
                    onChange={(event) => search.setLevelMax(event.target.value)}
                />
                <Select
                    value={state.slot ?? ANY_VALUE}
                    onValueChange={(slot) =>
                        search.setSlot(slot === ANY_VALUE ? null : slot)
                    }
                >
                    <SelectTrigger className="w-44" aria-label="Emplacement">
                        <SelectValue placeholder="Emplacement" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={ANY_VALUE}>
                            Tous les emplacements
                        </SelectItem>
                        {options.slots.map((slot) => (
                            <SelectItem key={slot.slug} value={slot.slug}>
                                {slot.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <Select
                    value={state.type ?? ANY_VALUE}
                    onValueChange={(type) =>
                        search.setType(type === ANY_VALUE ? null : type)
                    }
                >
                    <SelectTrigger className="w-44" aria-label="Type">
                        <SelectValue placeholder="Type" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={ANY_VALUE}>
                            Tous les types
                        </SelectItem>
                        {options.types.map((type) => (
                            <SelectItem key={type.id} value={String(type.id)}>
                                {type.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                {selectedSet && (
                    <Badge variant="secondary" className="gap-1">
                        {selectedSet.name}
                        <button
                            type="button"
                            aria-label="Retirer le filtre de panoplie"
                            onClick={search.clearSet}
                        >
                            <X className="size-3" />
                        </button>
                    </Badge>
                )}
            </div>

            <div className="space-y-2">
                {state.stats.map((row, position) => (
                    <StatFilterRow
                        key={position}
                        row={row}
                        stats={options.stats}
                        onChange={(patch) => search.updateStat(position, patch)}
                        onRemove={() => search.removeStat(position)}
                    />
                ))}
                <div className="flex items-center gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        disabled={state.stats.length >= MAX_STAT_FILTERS}
                        onClick={search.addStat}
                    >
                        <Plus className="size-4" />
                        Filtrer par caractéristique
                    </Button>
                    {activeCount > 0 && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            onClick={search.reset}
                        >
                            <RotateCcw className="size-4" />
                            Réinitialiser ({activeCount})
                        </Button>
                    )}
                </div>
            </div>
        </form>
    );
}
