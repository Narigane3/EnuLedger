import { Form } from '@inertiajs/react';
import { Copy } from 'lucide-react';
import FormField from '@/components/molecules/form-field';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { SET_NAME_MAX_LENGTH } from '@/domain/sets';
import type { EquipmentSet } from '@/domain/sets';
import ExportLink from '@/components/molecules/export-link';
import { destroy, duplicate, exportMethod, update } from '@/routes/sets';

export default function EquipmentSetHeader({ set }: { set: EquipmentSet }) {
    return (
        <div className="flex flex-wrap items-end justify-between gap-4">
            <Form
                {...update.form(set.id)}
                options={{ preserveScroll: true }}
                className="flex items-end gap-2"
            >
                {({ processing, errors }) => (
                    <>
                        <FormField
                            id="set-name"
                            label="Nom"
                            error={errors.name}
                        >
                            <Input
                                id="set-name"
                                name="name"
                                defaultValue={set.name}
                                maxLength={SET_NAME_MAX_LENGTH}
                                required
                                className="w-64"
                            />
                        </FormField>
                        <Button
                            variant="secondary"
                            disabled={processing}
                            data-test="rename-set"
                        >
                            Renommer
                        </Button>
                    </>
                )}
            </Form>

            <div className="flex flex-wrap gap-2">
                <ExportLink href={exportMethod.url(set.id)} />
                <Form {...duplicate.form(set.id)}>
                    {({ processing }) => (
                        <Button
                            variant="secondary"
                            disabled={processing}
                            data-test="duplicate-set"
                        >
                            <Copy /> Dupliquer
                        </Button>
                    )}
                </Form>

                <Dialog>
                    <DialogTrigger asChild>
                        <Button variant="destructive" data-test="delete-set">
                            Supprimer
                        </Button>
                    </DialogTrigger>
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>Supprimer {set.name} ?</DialogTitle>
                            <DialogDescription>
                                L&apos;ensemble et ses lignes seront retirés de
                                votre liste. Ils pourront être restaurés pendant
                                30 jours.
                            </DialogDescription>
                        </DialogHeader>
                        <Form {...destroy.form(set.id)}>
                            {({ processing }) => (
                                <DialogFooter className="gap-2">
                                    <DialogClose asChild>
                                        <Button
                                            variant="secondary"
                                            type="button"
                                        >
                                            Annuler
                                        </Button>
                                    </DialogClose>
                                    <Button
                                        variant="destructive"
                                        disabled={processing}
                                        data-test="confirm-delete-set"
                                    >
                                        Supprimer
                                    </Button>
                                </DialogFooter>
                            )}
                        </Form>
                    </DialogContent>
                </Dialog>
            </div>
        </div>
    );
}
