import { describeTax } from '@/domain/ledger/presenter';
import { formatKamas } from './kamas';
import { FIXED_SLOT_SLUGS } from './rules';
import { STATUS_LABELS } from './status';
import type { ItemEvent, SetItem, SlotGroup } from './types';

/** Groups lines by slot, keeping the order received (sorted by slot then position). */
export function groupBySlot(items: SetItem[]): SlotGroup[] {
    const groups = new Map<number, SlotGroup>();

    for (const item of items) {
        const group = groups.get(item.slot.id) ?? {
            slot: item.slot,
            items: [],
        };

        group.items.push(item);
        groups.set(item.slot.id, group);
    }

    return [...groups.values()];
}

const FIELD_LABELS: Record<string, string> = {
    estimated_price: 'Prix estimé',
    purchase_price: "Prix d'achat",
    sale_price: 'Prix de vente',
};

function statusLabel(status: ItemEvent['from']): string {
    return status ? STATUS_LABELS[status] : '—';
}

function taxSuffix(event: ItemEvent): string {
    return event.meta?.tax === undefined
        ? ''
        : ` · ${describeTax(event.meta.tax, event.meta.tax_rate)}`;
}

function netSuffix(event: ItemEvent): string {
    return event.meta?.net === undefined
        ? ''
        : ` (net réalisé : ${formatKamas(event.meta.net)})`;
}

/** One-line French description of a history entry. */
export function describeEvent(event: ItemEvent): string {
    const amount = formatKamas(event.amount);

    switch (event.type) {
        case 'created':
            return 'Ligne ajoutée';
        case 'cleared':
            return `Équipement retiré${event.meta?.name ? ` (${event.meta.name})` : ''}`;
        case 'listed':
            return `Mis en vente à ${amount}${taxSuffix(event)}`;
        case 'relisted': {
            const from = formatKamas(event.meta?.from);

            return `Remis en vente à ${amount}${from ? ` (avant : ${from})` : ''}${taxSuffix(event)}`;
        }
        case 'sold':
            return `Vendu ${amount}${netSuffix(event)}`;
        case 'withdrawn':
            return `Retiré de la vente (${statusLabel(event.to)})`;
        case 'transferred': {
            const meta = event.meta;

            return `Transféré de ${meta?.from_character ?? '?'} (${meta?.from_set ?? '?'}) vers ${meta?.to_character ?? '?'} (${meta?.to_set ?? '?'})`;
        }
        case 'price_changed': {
            const label = FIELD_LABELS[event.meta?.field ?? ''] ?? 'Prix';
            const from = formatKamas(event.meta?.from);

            return `${label} : ${from || '—'} → ${amount || '—'}`;
        }
        default:
            return `${statusLabel(event.from)} → ${statusLabel(event.to)}`;
    }
}

export function formatDateTime(iso: string): string {
    return new Date(iso).toLocaleString('fr-FR', {
        dateStyle: 'short',
        timeStyle: 'short',
    });
}

/** A line the user has not filled yet (no name, nothing from the catalogue). */
/** Equipment lines (hat, cloak, rings...) stay in the set: only the other lines can be removed. */
export function isRemovable(item: { slot: { slug: string } }): boolean {
    return !(FIXED_SLOT_SLUGS as readonly string[]).includes(item.slot.slug);
}

export function isEmptyLine(item: SetItem): boolean {
    return item.name === null && item.catalogItemId === null;
}

/** Query of the catalogue pre-filtered on a line's slot, in "add to this set" mode. */
export function catalogSearchQuery(
    setId: number,
    slotSlug: string,
): { slot: string; for_set: number } {
    return { slot: slotSlug, for_set: setId };
}
