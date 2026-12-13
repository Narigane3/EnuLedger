import { Form } from '@inertiajs/react';
import CharacterController from '@/actions/App/Http/Controllers/Characters/CharacterController';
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
import type { Character } from '@/domain/characters';

export default function DeleteCharacterDialog({
    character,
}: {
    character: Character;
}) {
    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button variant="destructive" data-test="delete-character">
                    Supprimer
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Supprimer {character.name} ?</DialogTitle>
                    <DialogDescription>
                        Le personnage et ses ensembles seront retirés de votre
                        liste. Ils pourront être restaurés pendant 30 jours.
                    </DialogDescription>
                </DialogHeader>
                <Form {...CharacterController.destroy.form(character.id)}>
                    {({ processing }) => (
                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button variant="secondary" type="button">
                                    Annuler
                                </Button>
                            </DialogClose>
                            <Button
                                variant="destructive"
                                disabled={processing}
                                data-test="confirm-delete-character"
                            >
                                Supprimer
                            </Button>
                        </DialogFooter>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
