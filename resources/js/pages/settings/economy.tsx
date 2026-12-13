import { Form, Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import FormField from '@/components/molecules/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { HDV_TAX_RATE_STEP } from '@/domain/ledger';
import {
    PERCENT_MAX,
    PERCENT_MIN,
    STALE_DAYS_MAX,
    STALE_DAYS_MIN,
} from '@/domain/profitability';
import type { ProfitabilitySettings } from '@/domain/profitability';
import { edit } from '@/routes/economy';
import EconomyController from '@/actions/App/Http/Controllers/Settings/EconomyController';

export default function Economy({
    hdvTaxRate,
    profitability,
}: {
    hdvTaxRate: number;
    profitability: ProfitabilitySettings;
}) {
    return (
        <>
            <Head title="Économie" />

            <h1 className="sr-only">Réglages économiques</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Taxe de l'hôtel de vente"
                    description="Pourcentage prélevé sur le prix affiché à chaque mise en vente"
                />

                <Form
                    {...EconomyController.update.form()}
                    options={{ preserveScroll: true }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <FormField
                                id="hdv_tax_rate"
                                label="Taux de taxe (%)"
                                error={errors.hdv_tax_rate}
                            >
                                <Input
                                    id="hdv_tax_rate"
                                    name="hdv_tax_rate"
                                    type="number"
                                    inputMode="decimal"
                                    min={0}
                                    max={100}
                                    step={HDV_TAX_RATE_STEP}
                                    defaultValue={hdvTaxRate}
                                    required
                                    className="max-w-40"
                                />
                            </FormField>

                            <div className="space-y-4 border-t pt-6">
                                <Heading
                                    variant="small"
                                    title="Rentabilité"
                                    description="Seuils du feu tricolore et fraîcheur des prix, utilisés par la production, le négoce et les classements"
                                />

                                <FormField
                                    id="profit_green_percent"
                                    label="Seuil « Rentable » (marge en %)"
                                    error={errors.profit_green_percent}
                                >
                                    <Input
                                        id="profit_green_percent"
                                        name="profit_green_percent"
                                        type="number"
                                        inputMode="decimal"
                                        min={PERCENT_MIN}
                                        max={PERCENT_MAX}
                                        step={0.1}
                                        defaultValue={
                                            profitability.greenPercent
                                        }
                                        required
                                        className="max-w-40"
                                    />
                                </FormField>

                                <FormField
                                    id="profit_amber_percent"
                                    label="Seuil « Limite » (marge en %)"
                                    error={errors.profit_amber_percent}
                                >
                                    <Input
                                        id="profit_amber_percent"
                                        name="profit_amber_percent"
                                        type="number"
                                        inputMode="decimal"
                                        min={PERCENT_MIN}
                                        max={PERCENT_MAX}
                                        step={0.1}
                                        defaultValue={
                                            profitability.amberPercent
                                        }
                                        required
                                        className="max-w-40"
                                    />
                                </FormField>

                                <FormField
                                    id="price_stale_days"
                                    label="Un prix relevé est ancien après (jours)"
                                    error={errors.price_stale_days}
                                >
                                    <Input
                                        id="price_stale_days"
                                        name="price_stale_days"
                                        type="number"
                                        inputMode="numeric"
                                        min={STALE_DAYS_MIN}
                                        max={STALE_DAYS_MAX}
                                        step={1}
                                        defaultValue={profitability.staleDays}
                                        required
                                        className="max-w-40"
                                    />
                                </FormField>

                                <p className="text-sm text-muted-foreground">
                                    Une marge au-dessus du seuil « Rentable »
                                    est verte, entre les deux seuils orange, en
                                    dessous du seuil « Limite » rouge. Ces
                                    indicateurs reposent sur des prix saisis :
                                    ils sont indicatifs.
                                </p>
                            </div>

                            <p className="text-sm text-muted-foreground">
                                Le nouveau taux ne s&apos;applique qu&apos;aux
                                prochaines mises en vente. Les taxes déjà payées
                                sur vos items ne sont jamais recalculées. La
                                taxe est due à chaque mise en vente, même si
                                l&apos;objet ne se vend pas.
                            </p>

                            <Button
                                disabled={processing}
                                data-test="save-economy"
                            >
                                Enregistrer
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

Economy.layout = {
    breadcrumbs: [{ title: 'Économie', href: edit() }],
};
