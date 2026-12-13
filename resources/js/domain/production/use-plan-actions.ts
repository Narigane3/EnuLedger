import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import { complete, destroy, store, update } from '@/routes/production/plans';
import { update as updateLine } from '@/routes/production/plans/lines';
import type { PlanField, PlanLineField } from './types';

function firstError(errors: Record<string, string>): string {
    return Object.values(errors)[0] ?? 'Enregistrement impossible.';
}

const options = {
    preserveScroll: true,
    preserveState: true,
    onError: (errors: Record<string, string>) =>
        toast.error(firstError(errors)),
};

/** Plan-level fields: the server recomputes every cost and the page props are refreshed. */
export function savePlan(
    planId: number,
    field: PlanField,
    value: string | number | boolean | null,
): void {
    router.patch(update.url(planId), { [field]: value }, options);
}

export function savePlanLine(
    planId: number,
    lineId: number,
    field: PlanLineField,
    value: string | number | boolean | null,
): void {
    router.patch(
        updateLine.url({ plan: planId, line: lineId }),
        { [field]: value },
        options,
    );
}

export function createPlan(
    catalogItemId: number,
    serverId: number,
    quantity = 1,
): void {
    router.post(
        store.url(),
        { catalog_item_id: catalogItemId, server_id: serverId, quantity },
        { onError: (errors) => toast.error(firstError(errors)) },
    );
}

export function completePlan(planId: number): void {
    router.post(complete.url(planId), {}, options);
}

export function deletePlan(planId: number): void {
    router.delete(destroy.url(planId));
}
