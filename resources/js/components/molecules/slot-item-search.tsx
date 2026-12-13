import { useState } from 'react';
import ItemImage from '@/components/atoms/item-image';
import LevelBadge from '@/components/atoms/level-badge';
import { Input } from '@/components/ui/input';
import { addCatalogItemToSet } from '@/domain/catalog';
import { ITEM_NAME_MAX_LENGTH } from '@/domain/sets';
import { useItemSearch } from '@/domain/trading';

/**
 * Name field of a free line: typing searches the catalogue among the items that fit the slot, and
 * picking one fills the line (it becomes a "to buy" line linked to the catalogue). A text that is
 * not picked is kept as a free name.
 */
export default function SlotItemSearch({
    setId,
    slotSlug,
    onFreeName,
}: {
    setId: number;
    slotSlug: string;
    onFreeName: (name: string | null) => void;
}) {
    const [text, setText] = useState('');
    const [open, setOpen] = useState(false);
    const { results, searching } = useItemSearch(text, slotSlug);

    return (
        <div className="relative">
            <Input
                value={text}
                maxLength={ITEM_NAME_MAX_LENGTH}
                placeholder="Emplacement libre : rechercher dans le catalogue"
                aria-label="Nom de l'équipement"
                aria-expanded={open && results.length > 0}
                role="combobox"
                autoComplete="off"
                className="h-8 min-w-44"
                data-test="slot-item-search"
                onChange={(event) => {
                    setText(event.target.value);
                    setOpen(true);
                }}
                onFocus={() => setOpen(true)}
                onBlur={() => {
                    setOpen(false);

                    const next = text.trim();

                    if (next !== '') {
                        onFreeName(next);
                    }
                }}
                onKeyDown={(event) =>
                    event.key === 'Enter' && event.currentTarget.blur()
                }
            />
            {open && (results.length > 0 || searching) && (
                <ul
                    role="listbox"
                    className="absolute z-50 mt-1 max-h-60 w-full min-w-64 overflow-auto rounded-md border bg-popover p-1 shadow-md"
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
                                data-test="slot-search-result"
                                onMouseDown={(event) => event.preventDefault()}
                                onClick={() => {
                                    setOpen(false);
                                    setText('');

                                    if (result.catalogItemId !== null) {
                                        addCatalogItemToSet(
                                            setId,
                                            result.catalogItemId,
                                        );
                                    }
                                }}
                            >
                                {result.imageUrl && (
                                    <ItemImage
                                        src={result.imageUrl}
                                        alt=""
                                        className="size-6"
                                    />
                                )}
                                <span className="flex-1">{result.name}</span>
                                {result.level !== null && (
                                    <LevelBadge level={result.level} />
                                )}
                            </button>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
