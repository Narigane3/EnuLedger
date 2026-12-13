import { Form } from '@inertiajs/react';
import FormField from '@/components/molecules/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { SET_NAME_MAX_LENGTH } from '@/domain/sets';
import { store } from '@/routes/characters/sets';

export default function CreateSetForm({
    characterId,
}: {
    characterId: number;
}) {
    return (
        <Form {...store.form(characterId)} className="flex items-end gap-2">
            {({ processing, errors }) => (
                <>
                    <FormField
                        id="new-set-name"
                        label="Nouvel ensemble"
                        error={errors.name}
                    >
                        <Input
                            id="new-set-name"
                            name="name"
                            maxLength={SET_NAME_MAX_LENGTH}
                            required
                            placeholder="Ex. Stuff 80"
                            className="w-64"
                        />
                    </FormField>
                    <Button disabled={processing} data-test="create-set">
                        Créer
                    </Button>
                </>
            )}
        </Form>
    );
}
