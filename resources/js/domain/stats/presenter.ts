import { DEFAULT_SEARCH_GAIN, SNAPSHOT_DELTA_LIMIT } from './rules';
import { STAT_GROUP_LABELS, STAT_GROUP_ORDER } from './rules';
import type {
    CharacteristicDraft,
    CompareSetRow,
    StatGroupKey,
    CharacteristicRow,
    ConstraintResult,
    ItemConstraints,
    PanopliePanel,
    SnapshotDelta,
    StatGroup,
    StatOptions,
    StatSnapshot,
    StatsSummary,
    StatTotal,
    StatsView,
    ValueMode,
} from './types';

/** Totals grouped in the display order of the groups. Empty groups are dropped. */
export function groupTotals(totals: StatTotal[]): StatGroup[] {
    return STAT_GROUP_ORDER.map((key) => ({
        key,
        label: STAT_GROUP_LABELS[key],
        totals: totals.filter((total) => total.group === key),
    })).filter((group) => group.totals.length > 0);
}

/** "+12", "-5", "0". */
export function formatSigned(value: number): string {
    if (value === 0) {
        return '0';
    }

    return value > 0 ? `+${value}` : `${value}`;
}

export function formatDate(iso: string): string {
    return new Date(iso).toLocaleString('fr-FR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

/** Query string of the stats page (view and value mode overrides). */
export function statsQuery(
    view: StatsView,
    valueMode: ValueMode,
): Record<string, string> {
    return { view, value_mode: valueMode };
}

/* ----------------------------- Constraints ----------------------------- */

export function failingResults(
    results: ConstraintResult[],
): ConstraintResult[] {
    return results.filter((result) => result.status === 'fail');
}

/** Failing items first, then items with only unknown constraints. Satisfied-only items are dropped. */
export function sortConstraints(
    constraints: ItemConstraints[],
): ItemConstraints[] {
    const weight = (item: ItemConstraints) =>
        failingResults(item.results).length > 0 ? 0 : 1;

    return constraints
        .filter((item) => item.results.some((r) => r.status !== 'ok'))
        .sort(
            (a, b) =>
                weight(a) - weight(b) || a.name.localeCompare(b.name, 'fr'),
        );
}

/** "il manque 25", or the plain label when nothing is missing. */
export function describeConstraint(result: ConstraintResult): string {
    if (result.status === 'unknown') {
        return result.raw ?? result.label;
    }

    if (
        result.status === 'fail' &&
        result.missing !== null &&
        result.missing > 0
    ) {
        return `${result.label} · il manque ${result.missing}`;
    }

    return result.label;
}

/** Constraint results of the set page, by set line id (only the ones that are not satisfied). */
export function constraintsByItem(
    summary: StatsSummary,
): Record<number, ConstraintResult[]> {
    const byItem: Record<number, ConstraintResult[]> = {};

    for (const entry of summary.constraints) {
        const results = entry.results.filter((r) => r.status !== 'ok');

        if (results.length > 0) {
            byItem[entry.itemId] = results;
        }
    }

    return byItem;
}

export function bannerMessage(failing: number): string {
    return failing === 1
        ? '1 contrainte non respectée'
        : `${failing} contraintes non respectées`;
}

/** Tooltip text of a line badge. */
export function describeLineConstraints(results: ConstraintResult[]): string {
    return results.map(describeConstraint).join('\n');
}

/* ------------------------------ Panoplies ------------------------------ */

export function panoplieProgress(panoplie: PanopliePanel): number {
    return panoplie.total === 0
        ? 0
        : Math.round((panoplie.owned / panoplie.total) * 100);
}

export function describePanoplieTier(panoplie: PanopliePanel): string {
    return panoplie.activeTier === null
        ? 'Aucun bonus actif'
        : `Bonus ${panoplie.activeTier} pièces actif`;
}

export function describeNextTier(panoplie: PanopliePanel): string | null {
    if (panoplie.nextTier === null) {
        return null;
    }

    const gains = panoplie.nextGain
        .map((gain) => `${formatSigned(gain.delta)} ${gain.stat}`)
        .join(', ');

    return `Palier ${panoplie.nextTier} pièces : ${gains}`;
}

/* ------------------------- Characteristic editing ------------------------ */

export function emptyDraft(
    stat = '',
    source: CharacteristicDraft['source'] = 'manual',
): CharacteristicDraft {
    return {
        key: `${source}-${stat}-${Math.random().toString(36).slice(2, 8)}`,
        stat,
        source,
        value: '',
    };
}

/** Rows of the form: every saved row, plus an empty base row for each base point stat that has none. */
export function buildDrafts(
    rows: CharacteristicRow[],
    baseStats: readonly string[],
): CharacteristicDraft[] {
    const drafts = rows.map((row) => ({
        key: `${row.source}-${row.stat}`,
        stat: row.stat,
        source: row.source,
        value: String(row.value),
    }));

    for (const stat of baseStats) {
        if (!rows.some((row) => row.source === 'base' && row.stat === stat)) {
            drafts.push({
                key: `base-${stat}`,
                stat,
                source: 'base',
                value: '',
            });
        }
    }

    return drafts;
}

/** Only complete rows are sent (a stat and an integer). */
export function draftsPayload(
    drafts: CharacteristicDraft[],
): CharacteristicRow[] {
    return drafts
        .map((draft) => ({
            stat: draft.stat,
            source: draft.source,
            value: Number.parseInt(draft.value, 10),
        }))
        .filter((row) => row.stat !== '' && Number.isFinite(row.value));
}

/** Stats a manual bonus can be added for, as a flat list. */
export function allStatNames(options: StatOptions): string[] {
    return STAT_GROUP_ORDER.flatMap((group) => options.groups[group] ?? []);
}

/* ---------------------------- Catalogue shortcut ------------------------- */

/** Query of catalog.index to find items that bring `gain` more of `stat`, within the reference level. */
export function missingStatQuery(
    stat: string,
    gain: number,
    setId: number,
    referenceLevel: number,
): Record<string, string | number> {
    return {
        'stats[0][stat]': stat,
        'stats[0][min]': Math.max(1, gain),
        for_set: setId,
        level_max: referenceLevel,
    };
}

/** How many points are missing for a stat according to the failing constraints (0 when none). */
export function missingFor(
    constraints: ItemConstraints[],
    stat: string,
): number {
    return constraints
        .flatMap((item) => failingResults(item.results))
        .filter((result) => result.stat === stat)
        .reduce((max, result) => Math.max(max, result.missing ?? 0), 0);
}

export function searchGain(missing: number): number {
    return missing > 0 ? missing : DEFAULT_SEARCH_GAIN;
}

export function describeSearch(stat: string, missing: number): string {
    return missing > 0
        ? `Il me manque ${missing} ${stat}`
        : `Chercher +${DEFAULT_SEARCH_GAIN} ${stat}`;
}

/* ------------------------------ Snapshots ------------------------------- */

/** The biggest stat changes between a snapshot and the previous (older) one. */
export function snapshotDeltas(
    snapshot: StatSnapshot,
    previous: StatSnapshot | undefined,
): SnapshotDelta[] {
    if (previous === undefined) {
        return [];
    }

    const stats = new Set([
        ...Object.keys(snapshot.stats),
        ...Object.keys(previous.stats),
    ]);

    return [...stats]
        .map((stat) => ({
            stat,
            delta: (snapshot.stats[stat] ?? 0) - (previous.stats[stat] ?? 0),
        }))
        .filter((entry) => entry.delta !== 0)
        .sort((a, b) => Math.abs(b.delta) - Math.abs(a.delta))
        .slice(0, SNAPSHOT_DELTA_LIMIT);
}

/* ---------------------------- Set comparison ---------------------------- */

/** Comparison rows grouped in the display order of the stat groups. */
export function groupRows(
    rows: CompareSetRow[],
): { key: StatGroupKey; label: string; rows: CompareSetRow[] }[] {
    return STAT_GROUP_ORDER.map((key) => ({
        key,
        label: STAT_GROUP_LABELS[key],
        rows: rows.filter((row) => row.group === key),
    })).filter((group) => group.rows.length > 0);
}
