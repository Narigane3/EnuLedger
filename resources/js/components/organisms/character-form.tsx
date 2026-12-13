import { Form } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import FormField from '@/components/molecules/form-field';
import ReferenceSelect from '@/components/molecules/reference-select';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    CHARACTER_NAME_MAX_LENGTH,
    CHARACTER_NOTES_MAX_LENGTH,
} from '@/domain/characters';
import type { Character, CharacterReferences } from '@/domain/characters';

type FormAction = Pick<ComponentProps<typeof Form>, 'action' | 'method'>;

export default function CharacterForm({
    formAction,
    references,
    character,
    submitLabel,
}: {
    formAction: FormAction;
    references: CharacterReferences;
    character?: Character;
    submitLabel: string;
}) {
    return (
        <Form {...formAction} className="max-w-xl space-y-6">
            {({ processing, errors }) => (
                <>
                    <FormField id="name" label="Nom" error={errors.name}>
                        <Input
                            id="name"
                            name="name"
                            defaultValue={character?.name}
                            maxLength={CHARACTER_NAME_MAX_LENGTH}
                            required
                            autoFocus
                            placeholder="Nom du personnage"
                        />
                    </FormField>

                    <ReferenceSelect
                        id="breed_class_id"
                        name="breed_class_id"
                        label="Classe"
                        placeholder="Choisir une classe"
                        options={references.breedClasses}
                        defaultValue={character?.breedClass.id}
                        error={errors.breed_class_id}
                    />

                    <ReferenceSelect
                        id="server_id"
                        name="server_id"
                        label="Serveur"
                        placeholder="Choisir un serveur"
                        options={references.servers}
                        defaultValue={character?.server.id}
                        error={errors.server_id}
                    />

                    <FormField id="notes" label="Notes" error={errors.notes}>
                        <textarea
                            id="notes"
                            name="notes"
                            defaultValue={character?.notes ?? ''}
                            maxLength={CHARACTER_NOTES_MAX_LENGTH}
                            rows={4}
                            className="min-h-20 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        />
                    </FormField>

                    <Button disabled={processing} data-test="submit-character">
                        {submitLabel}
                    </Button>
                </>
            )}
        </Form>
    );
}
