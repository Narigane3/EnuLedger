import { router } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { toast } from 'sonner';
import { store } from '@/routes/characters/import';
import {
    removeLine,
    toDraft,
    toPayload,
    toggleCatalogLink,
    updateLine,
} from './draft';
import { compareWithSheet, estimateTotals } from './estimate';
import { firstErrorMessage } from './presenter';
import type { ImportDraftLine, ImportPreviewProps } from './types';

/** Editing state of the import preview and the confirm call. */
export function useImportDraft(props: ImportPreviewProps) {
    const [setName, setSetName] = useState(props.setName);
    const [lines, setLines] = useState<ImportDraftLine[]>(() =>
        toDraft(props.lines),
    );
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    const estimate = useMemo(() => estimateTotals(lines), [lines]);
    const comparison = useMemo(
        () => compareWithSheet(estimate, props.sheetTotals),
        [estimate, props.sheetTotals],
    );

    function confirm() {
        setProcessing(true);
        router.post(store(props.character.id).url, toPayload(setName, lines), {
            preserveScroll: true,
            onError: (serverErrors) => {
                setErrors(serverErrors);
                toast.error(firstErrorMessage(serverErrors));
            },
            onSuccess: () => setErrors({}),
            onFinish: () => setProcessing(false),
        });
    }

    return {
        setName,
        setSetName,
        lines,
        errors,
        processing,
        estimate,
        comparison,
        change: (key: string, changes: Partial<ImportDraftLine>) =>
            setLines((current) => updateLine(current, key, changes)),
        remove: (key: string) =>
            setLines((current) => removeLine(current, key)),
        toggleLink: (key: string) =>
            setLines((current) => toggleCatalogLink(current, key)),
        confirm,
    };
}
