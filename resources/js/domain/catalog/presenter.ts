import { CARD_EFFECTS_COUNT } from './rules';
import type { CatalogListItem, CatalogWeapon } from './types';

export function levelLabel(level: number): string {
    return `Niv. ${level}`;
}

export function resultsLabel(total: number): string {
    return total === 1 ? '1 résultat' : `${total} résultats`;
}

export function piecesLabel(pieces: number): string {
    return pieces === 1 ? '1 pièce' : `${pieces} pièces`;
}

/** e.g. "3 PA · portée 1-1 · 30 % crit (+5)". Empty when there is nothing to say. */
export function weaponSummary(weapon: CatalogWeapon): string {
    const parts: string[] = [];

    if (weapon.apCost !== null) {
        parts.push(`${weapon.apCost} PA`);
    }

    if (weapon.range !== null) {
        parts.push(`portée ${weapon.range.min}-${weapon.range.max}`);
    }

    if (weapon.criticalHitProbability !== null) {
        const bonus =
            weapon.criticalHitBonus !== null
                ? ` (+${weapon.criticalHitBonus})`
                : '';
        parts.push(`${weapon.criticalHitProbability} % crit${bonus}`);
    }

    if (weapon.maxCastPerTurn !== null) {
        parts.push(`${weapon.maxCastPerTurn} lancer(s) par tour`);
    }

    return parts.join(' · ');
}

/** "Chapeau · Panoplie du Bouftou" style one-liner for a result card. */
export function describeListItem(item: CatalogListItem): string {
    return [item.type ?? item.slot, item.setName]
        .filter((part): part is string => Boolean(part))
        .join(' · ');
}

export function cardEffects(item: CatalogListItem): string[] {
    return item.effects.slice(0, CARD_EFFECTS_COUNT);
}
