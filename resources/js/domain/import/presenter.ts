import type { ImportDraftLine } from './types';

export function describeCatalogMatch(line: ImportDraftLine): string | null {
    if (line.proposedCatalogItemId === null) {
        return null;
    }

    return line.linked
        ? `Lié : ${line.catalogMatch ?? 'item du catalogue'}`
        : 'Lien au catalogue retiré';
}

export function describeSlot(line: ImportDraftLine): string {
    const base = line.slotName ?? 'Emplacement inconnu';

    return line.slotSlug !== null && line.position > 1
        ? `${base} ${line.position}`
        : base;
}

export function importSummary(lines: ImportDraftLine[]): string {
    const named = lines.filter((line) => line.name).length;

    return `${named} item${named > 1 ? 's' : ''} sur ${lines.length} ligne${lines.length > 1 ? 's' : ''}`;
}

export function firstErrorMessage(errors: Record<string, string>): string {
    return Object.values(errors)[0] ?? "L'import a échoué.";
}

/** Server validation keys look like "lines.3.name": returns the messages of one line. */
export function lineErrors(
    errors: Record<string, string>,
    index: number,
): string[] {
    const prefix = `lines.${index}.`;

    return Object.entries(errors)
        .filter(([key]) => key.startsWith(prefix))
        .map(([, message]) => message);
}
