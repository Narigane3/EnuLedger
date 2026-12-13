import type { PurchaseLine, Simulation } from './types';

/**
 * Cost of the lines the user ticked. Pure sums only: every other figure (indicators, suggested
 * order, affordability) is computed by the backend. Unpriced lines count as 0.
 */
export function simulateSelection(
    lines: PurchaseLine[],
    selectedIds: ReadonlySet<number>,
    budget: number | null,
): Simulation {
    let cost = 0;
    let count = 0;
    let unpricedCount = 0;

    for (const line of lines) {
        if (!selectedIds.has(line.setItemId)) {
            continue;
        }

        count++;
        cost += line.estimatedPrice ?? 0;

        if (line.unpriced) {
            unpricedCount++;
        }
    }

    return {
        count,
        cost,
        unpricedCount,
        budgetLeft: budget === null ? null : budget - cost,
    };
}

/** Toggles one id, returning a new set (React state friendly). */
export function toggleSelection(
    selected: ReadonlySet<number>,
    id: number,
): Set<number> {
    const next = new Set(selected);

    if (next.has(id)) {
        next.delete(id);
    } else {
        next.add(id);
    }

    return next;
}

/** Ticks every affordable line (the suggested purchase list). */
export function selectAffordable(lines: PurchaseLine[]): Set<number> {
    return new Set(
        lines.filter((line) => line.affordable).map((line) => line.setItemId),
    );
}
