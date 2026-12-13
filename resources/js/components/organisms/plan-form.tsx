import FormField from '@/components/molecules/form-field';
import KamasInput from '@/components/molecules/kamas-input';
import ServerSelect from '@/components/molecules/server-select';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { savePlan } from '@/domain/production';
import type { Plan, Reference } from '@/domain/production';

/** Plan settings saved field by field on blur; the server recomputes every cost. */
export default function PlanForm({
    plan,
    servers,
}: {
    plan: Plan;
    servers: Reference[];
}) {
    const locked = plan.status === 'crafted';

    return (
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <FormField id="plan-quantity" label="Quantité à fabriquer">
                <Input
                    key={plan.quantity}
                    id="plan-quantity"
                    type="number"
                    min={1}
                    defaultValue={plan.quantity}
                    disabled={locked}
                    onBlur={(event) => {
                        const next = Number(event.target.value);

                        if (next >= 1 && next !== plan.quantity) {
                            savePlan(plan.id, 'quantity', next);
                        }
                    }}
                />
            </FormField>

            <FormField id="plan-server" label="Serveur">
                <ServerSelect
                    servers={servers}
                    value={plan.serverId}
                    onChange={(serverId) =>
                        serverId !== plan.serverId &&
                        savePlan(plan.id, 'server_id', serverId)
                    }
                />
            </FormField>

            <FormField id="plan-minutes" label="Temps total (minutes)">
                <Input
                    key={plan.minutes ?? 'none'}
                    id="plan-minutes"
                    type="number"
                    min={0}
                    defaultValue={plan.minutes ?? ''}
                    placeholder="—"
                    disabled={locked}
                    onBlur={(event) => {
                        const text = event.target.value.trim();
                        const next = text === '' ? null : Number(text);

                        if (next !== plan.minutes) {
                            savePlan(plan.id, 'minutes', next);
                        }
                    }}
                />
            </FormField>

            <FormField id="plan-tool" label="Coût d'outillage ou d'atelier">
                <KamasInput
                    label="Coût d'outillage ou d'atelier"
                    value={plan.toolCost}
                    onCommit={(value) => savePlan(plan.id, 'tool_cost', value)}
                />
            </FormField>

            <FormField id="plan-travel" label="Frais de déplacement">
                <KamasInput
                    label="Frais de déplacement"
                    value={plan.travelCost}
                    onCommit={(value) =>
                        savePlan(plan.id, 'travel_cost', value)
                    }
                />
            </FormField>

            <FormField
                id="plan-expected"
                label="Prix de vente attendu (à l'unité)"
            >
                <KamasInput
                    label="Prix de vente attendu"
                    value={plan.expectedUnitPrice}
                    onCommit={(value) =>
                        savePlan(plan.id, 'expected_unit_price', value)
                    }
                />
            </FormField>

            <div className="flex items-center gap-2 sm:col-span-2 lg:col-span-3">
                <Checkbox
                    id="plan-harvest-value"
                    checked={plan.valueHarvested}
                    disabled={locked}
                    onCheckedChange={(checked) =>
                        savePlan(plan.id, 'value_harvested', checked === true)
                    }
                />
                <Label htmlFor="plan-harvest-value">
                    Valoriser les ressources récoltées au prix du marché (sinon
                    elles comptent pour zéro)
                </Label>
            </div>

            <div className="sm:col-span-2 lg:col-span-3">
                <FormField id="plan-notes" label="Notes">
                    <textarea
                        key={plan.notes ?? ''}
                        id="plan-notes"
                        defaultValue={plan.notes ?? ''}
                        rows={2}
                        maxLength={2000}
                        className="min-h-16 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        onBlur={(event) => {
                            const next = event.target.value.trim();

                            if (next !== (plan.notes ?? '')) {
                                savePlan(
                                    plan.id,
                                    'notes',
                                    next === '' ? null : next,
                                );
                            }
                        }}
                    />
                </FormField>
            </div>
        </div>
    );
}
