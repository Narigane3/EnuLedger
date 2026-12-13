import { useForm } from '@inertiajs/react';
import FormField from '@/components/molecules/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    IMPORT_ACCEPTED_FILE_TYPES,
    IMPORT_SAMPLE_LAYOUT,
    IMPORT_TEXT_MAX_LENGTH,
} from '@/domain/import';
import { preview } from '@/routes/characters/import';

export default function ImportUploadForm({
    characterId,
}: {
    characterId: number;
}) {
    const form = useForm<{ file: File | null; text: string }>({
        file: null,
        text: '',
    });

    const canSubmit = form.data.file !== null || form.data.text.trim() !== '';

    function submit(event: React.FormEvent) {
        event.preventDefault();
        form.post(preview(characterId).url, { forceFormData: true });
    }

    return (
        <form onSubmit={submit} className="max-w-2xl space-y-6">
            <FormField id="file" label="Fichier CSV" error={form.errors.file}>
                <Input
                    id="file"
                    type="file"
                    accept={IMPORT_ACCEPTED_FILE_TYPES}
                    onChange={(event) =>
                        form.setData('file', event.target.files?.[0] ?? null)
                    }
                />
            </FormField>

            <FormField
                id="text"
                label="… ou collez le contenu du tableur"
                error={form.errors.text}
            >
                <textarea
                    id="text"
                    value={form.data.text}
                    onChange={(event) =>
                        form.setData('text', event.target.value)
                    }
                    maxLength={IMPORT_TEXT_MAX_LENGTH}
                    rows={8}
                    className="min-h-32 w-full rounded-md border border-input bg-transparent px-3 py-2 font-mono text-xs shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
            </FormField>

            <details className="rounded-lg border p-3 text-sm">
                <summary className="cursor-pointer font-medium">
                    Format attendu
                </summary>
                <p className="mt-2 text-muted-foreground">
                    Une ligne par emplacement : emplacement, item, prix
                    d&apos;achat, prix de revente. Les séparateurs virgule,
                    point-virgule ou tabulation sont reconnus, les prix peuvent
                    s&apos;écrire « 90 000 K ». La ligne « total » est ignorée
                    et « 0 K » signifie « non renseigné ».
                </p>
                <pre className="mt-2 overflow-x-auto rounded bg-muted p-2 text-xs">
                    {IMPORT_SAMPLE_LAYOUT}
                </pre>
            </details>

            <Button
                disabled={form.processing || !canSubmit}
                data-test="import-preview"
            >
                Prévisualiser l&apos;import
            </Button>
        </form>
    );
}
