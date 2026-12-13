import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { Profession, RecipeSearchState } from '@/domain/production';

const ALL = 'all';

export default function RecipeFilters({
    state,
    professions,
    onChange,
}: {
    state: RecipeSearchState;
    professions: Profession[];
    onChange: (patch: Partial<RecipeSearchState>, immediate?: boolean) => void;
}) {
    return (
        <div className="flex flex-wrap items-end gap-3">
            <div className="space-y-1">
                <label
                    htmlFor="recipe-search"
                    className="text-xs text-muted-foreground"
                >
                    Rechercher
                </label>
                <Input
                    id="recipe-search"
                    value={state.q}
                    onChange={(event) => onChange({ q: event.target.value })}
                    placeholder="Nom de l'objet"
                    className="w-56"
                />
            </div>
            <div className="space-y-1">
                <span className="text-xs text-muted-foreground">Métier</span>
                <Select
                    value={state.profession === '' ? ALL : state.profession}
                    onValueChange={(value) =>
                        onChange(
                            { profession: value === ALL ? '' : value },
                            true,
                        )
                    }
                >
                    <SelectTrigger className="w-56" aria-label="Métier">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={ALL}>Tous les métiers</SelectItem>
                        {professions.map((profession) => (
                            <SelectItem
                                key={profession.key}
                                value={profession.key}
                            >
                                {profession.name} ({profession.recipesCount})
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>
            <div className="space-y-1">
                <label
                    htmlFor="recipe-level-min"
                    className="text-xs text-muted-foreground"
                >
                    Niveau min.
                </label>
                <Input
                    id="recipe-level-min"
                    type="number"
                    min={1}
                    max={200}
                    value={state.levelMin}
                    onChange={(event) =>
                        onChange({ levelMin: event.target.value })
                    }
                    className="w-24"
                />
            </div>
            <div className="space-y-1">
                <label
                    htmlFor="recipe-level-max"
                    className="text-xs text-muted-foreground"
                >
                    Niveau max.
                </label>
                <Input
                    id="recipe-level-max"
                    type="number"
                    min={1}
                    max={200}
                    value={state.levelMax}
                    onChange={(event) =>
                        onChange({ levelMax: event.target.value })
                    }
                    className="w-24"
                />
            </div>
        </div>
    );
}
