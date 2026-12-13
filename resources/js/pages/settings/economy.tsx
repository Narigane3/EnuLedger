import { Form, Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import FormField from '@/components/molecules/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { HDV_TAX_RATE_STEP } from '@/domain/ledger';
import { edit } from '@/routes/economy';
import EconomyController from '@/actions/App/Http/Controllers/Settings/EconomyController';

export default function Economy({ hdvTaxRate }: { hdvTaxRate: number }) {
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
