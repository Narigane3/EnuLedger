import { MAX_KAMAS } from './rules';

/**
 * Mirrors App\Domain\Shared\Kamas::parse.
 * "90k" = 90 000, "1,2m" = 1 200 000, "90 000 K" and "1 295 000 K" keep K as the unit.
 * Returns null for empty or unreadable input.
 */
export function parseKamas(input: string): number | null {
    const text = input.trim().toLowerCase().replace(/[  ]/g, ' ');
    const grouped = /^\d{1,3}( \d{3})+ ?k?$/.test(text);
    const compact = text.replace(/ /g, '');
    const match = /^(\d+(?:[.,]\d+)?)([km]?)$/.exec(compact);

    if (!match) {
        return null;
    }

    const multiplier =
        match[2] === 'm' ? 1_000_000 : match[2] === 'k' && !grouped ? 1_000 : 1;
    const value = Math.round(
        Number.parseFloat(match[1].replace(',', '.')) * multiplier,
    );

    return value <= MAX_KAMAS ? value : null;
}

/** 1295000 -> "1 295 000 K". */
export function formatKamas(value: number | null | undefined): string {
    if (value === null || value === undefined) {
        return '';
    }

    return `${value.toLocaleString('fr-FR').replace(/[  ]/g, ' ')} K`;
}
