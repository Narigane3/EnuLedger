import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import FormField from '@/components/molecules/form-field';
import ImportLinesTable from '@/components/organisms/import-lines-table';
import ImportRecapCard from '@/components/organisms/import-recap-card';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    countUnknownSlots,
    importSummary,
    useImportDraft,
} from '@/domain/import';
import type { ImportPreviewProps } from '@/domain/import';
import { SET_NAME_MAX_LENGTH } from '@/domain/sets';
import { index, show } from '@/routes/characters';
import { create } from '@/routes/characters/import';

export default function CharactersImportPreview(props: ImportPreviewProps) {
    const draft = useImportDraft(props);
    const unknownSlots = countUnknownSlots(draft.lines);

    return (
        <>
            <Head
                title={`Prévisualisation de l'import — ${props.character.name}`}
            />

            <div className="space-y-6 p-4">
                <Heading
                    title="Prévisualisation de l'import"
                    description="Vérifiez et corrigez les lignes avant de créer l'ensemble. Rien n'est enregistré pour l'instant."
                />

                {props.warnings.length > 0 && (
                    <Alert>
                        <AlertTitle>À vérifier</AlertTitle>
                        <AlertDescription>
                            <ul className="list-disc space-y-1 pl-4">
                                {props.warnings.map((warning) => (
                                    <li key={warning}>{warning}</li>
                                ))}
                            </ul>
                        </AlertDescription>
                    </Alert>
                )}

                <div className="max-w-md">
                    <FormField
                        id="set_name"
                        label="Nom de l'ensemble"
                        error={draft.errors.set_name}
                    >
                        <Input
                            id="set_name"
                            value={draft.setName}
                            onChange={(event) =>
                                draft.setSetName(event.target.value)
                            }
                            maxLength={SET_NAME_MAX_LENGTH}
                            required
                        />
                    </FormField>
                </div>

                <ImportRecapCard
                    estimate={draft.estimate}
                    comparison={draft.comparison}
                    summary={importSummary(draft.lines)}
                />

                {unknownSlots > 0 && (
                    <Alert variant="destructive">
                        <AlertTitle>Emplacements non reconnus</AlertTitle>
                        <AlertDescription>
                            {unknownSlots} ligne{unknownSlots > 1 ? 's' : ''}{' '}
                            sans emplacement : retirez-les avant de confirmer.
                        </AlertDescription>
                    </Alert>
                )}

                <ImportLinesTable
                    lines={draft.lines}
                    statuses={props.statuses}
                    errors={draft.errors}
                    onChange={draft.change}
                    onToggleLink={draft.toggleLink}
                    onRemove={draft.remove}
                />

                <div className="flex gap-2">
                    <Button
                        onClick={draft.confirm}
                        disabled={
                            draft.processing ||
                            draft.lines.length === 0 ||
                            draft.setName.trim() === ''
                        }
                        data-test="confirm-import"
                    >
                        Importer l&apos;ensemble
                    </Button>
                    <Button variant="secondary" asChild>
                        <Link href={create(props.character.id)}>Retour</Link>
                    </Button>
                    <Button variant="ghost" asChild>
                        <Link href={show(props.character.id)}>Annuler</Link>
                    </Button>
                </div>
            </div>
        </>
    );
}

CharactersImportPreview.layout = (props: ImportPreviewProps) => ({
    breadcrumbs: [
        { title: 'Personnages', href: index() },
        { title: props.character.name, href: show(props.character.id) },
        { title: 'Importer', href: create(props.character.id) },
    ],
});
