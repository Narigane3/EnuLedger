import { Form } from '@inertiajs/react';
import { AlertTriangle } from 'lucide-react';
import { useState } from 'react';
import SetStatsController from '@/actions/App/Http/Controllers/Sets/SetStatsController';
import LevelBadge from '@/components/atoms/level-badge';
import FormField from '@/components/molecules/form-field';
import SegmentedControl from '@/components/molecules/segmented-control';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { LEVEL_MAX, LEVEL_MIN, LEVEL_MODE_OPTIONS } from '@/domain/stats';
import type { LevelMode, StatsLevel, StatsSetSettings } from '@/domain/stats';

/** Required level of the set (highest item level), reference level used to check the items, target level. */
export default function LevelPanel({
    set,
    level,
}: {
    set: StatsSetSettings;
    level: StatsLevel;
}) {
    const [mode, setMode] = useState<LevelMode>(set.levelMode);

    return (
        <section className="space-y-4 rounded-xl border p-4">
            <div className="flex flex-wrap items-center gap-3">
                <h2 className="text-sm font-medium">Niveau</h2>
                <span className="text-sm" data-test="required-level">
                    Niveau requis : <LevelBadge level={level.required} />
                </span>
                {level.requiredBy && (
                    <span className="text-xs text-muted-foreground">
                        imposé par {level.requiredBy.name} (niveau{' '}
                        {level.requiredBy.level})
                    </span>
                )}
            </div>

            {level.targetWarning && level.target !== null && (
                <p
                    className="flex items-center gap-2 text-sm text-red-600 dark:text-red-400"
                    data-test="target-warning"
                >
                    <AlertTriangle className="size-4" />
                    Le niveau requis ({level.required}) dépasse le niveau visé (
                    {level.target}).
                </p>
            )}

            <Form
                {...SetStatsController.updateSettings.form(set.id)}
                options={{ preserveScroll: true }}
                className="flex flex-wrap items-end gap-4"
            >
                {({ processing, errors }) => (
                    <>
                        <input type="hidden" name="level_mode" value={mode} />
                        <SegmentedControl
                            label="Niveau de référence"
                            value={mode}
                            options={LEVEL_MODE_OPTIONS}
                            onChange={setMode}
                        />
                        {mode === 'manual' && (
                            <FormField
                                id="manual_level"
                                label="Niveau saisi"
                                error={errors.manual_level}
                            >
                                <Input
                                    id="manual_level"
                                    name="manual_level"
                                    type="number"
                                    min={LEVEL_MIN}
                                    max={LEVEL_MAX}
                                    defaultValue={set.manualLevel ?? ''}
                                    className="w-28"
                                />
                            </FormField>
                        )}
                        <FormField
                            id="target_level"
                            label="Niveau visé (optionnel)"
                            error={errors.target_level}
                        >
                            <Input
                                id="target_level"
                                name="target_level"
                                type="number"
                                min={LEVEL_MIN}
                                max={LEVEL_MAX}
                                defaultValue={set.targetLevel ?? ''}
                                className="w-28"
                            />
                        </FormField>
                        <Button disabled={processing} data-test="save-level">
                            Enregistrer
                        </Button>
                    </>
                )}
            </Form>

            <p className="text-xs text-muted-foreground">
                Niveau de référence utilisé pour contrôler les items :{' '}
                <strong>{level.reference}</strong>
                {level.mode === 'computed'
                    ? ' (calculé à partir des items)'
                    : ' (saisi)'}
                .
            </p>
        </section>
    );
}
