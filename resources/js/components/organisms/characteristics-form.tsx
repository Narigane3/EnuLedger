import { Form } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import SetStatsController from '@/actions/App/Http/Controllers/Sets/SetStatsController';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    allStatNames,
    BASE_POINT_STATS,
    buildDrafts,
    emptyDraft,
    SOURCE_LABELS,
} from '@/domain/stats';
import type {
    CharacteristicDraft,
    CharacteristicRow,
    StatOptions,
} from '@/domain/stats';

/**
 * Points typed by the user: base points (six characteristics, PA, PM), scrolls and manual bonuses (exo, temporary).
 * Sent as `characteristics[i][stat|source|value]`; the server replaces every row.
 */
export default function CharacteristicsForm({
    setId,
    rows,
    options,
}: {
    setId: number;
    rows: CharacteristicRow[];
    options: StatOptions;
}) {
    const [drafts, setDrafts] = useState<CharacteristicDraft[]>(() =>
        buildDrafts(rows, BASE_POINT_STATS),
    );
    const stats = allStatNames(options);

    const update = (key: string, changes: Partial<CharacteristicDraft>) =>
        setDrafts((current) =>
            current.map((draft) =>
                draft.key === key ? { ...draft, ...changes } : draft,
            ),
        );

    return (
        <Form
            {...SetStatsController.updateCharacteristics.form(setId)}
            options={{ preserveScroll: true }}
            className="space-y-4"
        >
            {({ processing, errors }) => (
                <>
                    <ul className="grid gap-2 md:grid-cols-2">
                        {drafts.map((draft, index) => {
                            const fixed =
                                draft.source === 'base' &&
                                BASE_POINT_STATS.includes(
                                    draft.stat as (typeof BASE_POINT_STATS)[number],
                                );

                            return (
                                <li
                                    key={draft.key}
                                    className="flex items-center gap-2"
                                >
                                    <input
                                        type="hidden"
                                        name={`characteristics[${index}][source]`}
                                        value={draft.source}
                                    />
                                    {fixed ? (
                                        <>
                                            <input
                                                type="hidden"
                                                name={`characteristics[${index}][stat]`}
                                                value={draft.stat}
                                            />
                                            <span className="w-40 text-sm">
                                                {draft.stat}{' '}
                                                <span className="text-xs text-muted-foreground">
                                                    (
                                                    {SOURCE_LABELS[
                                                        draft.source
                                                    ].toLowerCase()}
                                                    )
                                                </span>
                                            </span>
                                        </>
                                    ) : (
                                        <>
                                            <select
                                                name={`characteristics[${index}][stat]`}
                                                value={draft.stat}
                                                onChange={(event) =>
                                                    update(draft.key, {
                                                        stat: event.target
                                                            .value,
                                                    })
                                                }
                                                aria-label="Caractéristique"
                                                className="h-9 w-40 rounded-md border border-input bg-transparent px-2 text-sm"
                                            >
                                                <option value="">
                                                    Choisir…
                                                </option>
                                                {stats.map((stat) => (
                                                    <option
                                                        key={stat}
                                                        value={stat}
                                                    >
                                                        {stat}
                                                    </option>
                                                ))}
                                            </select>
                                        </>
                                    )}
                                    <Input
                                        name={`characteristics[${index}][value]`}
                                        type="number"
                                        value={draft.value}
                                        onChange={(event) =>
                                            update(draft.key, {
                                                value: event.target.value,
                                            })
                                        }
                                        aria-label={`${draft.stat || 'Valeur'} (${SOURCE_LABELS[draft.source]})`}
                                        className="w-28"
                                    />
                                    {!fixed && (
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            aria-label="Retirer la ligne"
                                            onClick={() =>
                                                setDrafts((current) =>
                                                    current.filter(
                                                        (entry) =>
                                                            entry.key !==
                                                            draft.key,
                                                    ),
                                                )
                                            }
                                        >
                                            <Trash2 />
                                        </Button>
                                    )}
                                </li>
                            );
                        })}
                    </ul>

                    {Object.values(errors).length > 0 && (
                        <p className="text-sm text-red-600 dark:text-red-400">
                            {Object.values(errors)[0]}
                        </p>
                    )}

                    <div className="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                setDrafts((current) => [
                                    ...current,
                                    emptyDraft('', 'scroll'),
                                ])
                            }
                        >
                            <Plus /> Parchemin
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                setDrafts((current) => [
                                    ...current,
                                    emptyDraft('', 'manual'),
                                ])
                            }
                        >
                            <Plus /> Bonus manuel
                        </Button>
                        <Button
                            disabled={processing}
                            data-test="save-characteristics"
                        >
                            Enregistrer les points
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}
