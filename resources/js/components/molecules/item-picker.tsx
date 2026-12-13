import { useState } from 'react';
import FormField from '@/components/molecules/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { ITEM_NAME_MAX_LENGTH, useItemSearch } from '@/domain/trading';
import type { PickedItem } from '@/domain/trading';

/**
 * Item field: type to search the catalogue (resources and equipment) and pick a result, or keep the
 * typed text as a free item name.
 */
export default function ItemPicker({
    id,
    value,
    onChange,
    error,
}: {
    id: string;
    value: PickedItem;
    onChange: (value: PickedItem) => void;
    error?: string;
}) {
    const [open, setOpen] = useState(false);
    const linked = value.catalogItemId !== null;
    const { results, searching } = useItemSearch(linked ? '' : value.name);

    return (
        <FormField id={id} label="Objet" error={error}>
            <div className="relative">
                <Input
                    id={id}
                    value={value.name}
                    maxLength={ITEM_NAME_MAX_LENGTH}
                    onChange={(event) => {
                        onChange({
                            catalogItemId: null,
                            name: event.target.value,
                        });
                        setOpen(true);
                    }}
                    onFocus={() => setOpen(true)}
                    onBlur={() => window.setTimeout(() => setOpen(false), 150)}
                    placeholder="Rechercher un objet ou saisir un nom"
                    autoComplete="off"
                    role="combobox"
                    aria-expanded={open && results.length > 0}
                    aria-controls={`${id}-results`}
                />
                {open && !linked && (results.length > 0 || searching) && (
                    <ul
                        id={`${id}-results`}
                        role="listbox"
                        className="absolute z-50 mt-1 max-h-60 w-full overflow-auto rounded-md border bg-popover p-1 shadow-md"
                    >
                        {searching && results.length === 0 && (
                            <li className="px-2 py-1.5 text-sm text-muted-foreground">
                                Recherche…
                            </li>
                        )}
                        {results.map((result) => (
                            <li
                                key={result.key}
                                role="option"
                                aria-selected={false}
                            >
                                <button
                                    type="button"
                                    className="flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-left text-sm hover:bg-accent"
                                    onMouseDown={(event) =>
                                        event.preventDefault()
                                    }
                                    onClick={() => {
                                        onChange({
                                            catalogItemId: result.catalogItemId,
                                            name: result.name,
                                        });
                                        setOpen(false);
                                    }}
                                >
                                    <span className="flex-1">
                                        {result.name}
                                    </span>
                                    <span className="text-xs text-muted-foreground">
                                        {result.category === 'resource'
                                            ? 'Ressource'
                                            : 'Équipement'}
                                        {result.level !== null
                                            ? ` · niv. ${result.level}`
                                            : ''}
                                    </span>
                                </button>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
            {linked ? (
                <p className="flex items-center gap-2 text-xs text-muted-foreground">
                    Lié au catalogue.
                    <Button
                        type="button"
                        variant="link"
                        size="sm"
                        className="h-auto p-0 text-xs"
                        onClick={() =>
                            onChange({ catalogItemId: null, name: value.name })
                        }
                    >
                        Délier
                    </Button>
                </p>
            ) : (
                <p className="text-xs text-muted-foreground">
                    Sans lien : l’objet est suivi par son nom.
                </p>
            )}
        </FormField>
    );
}
