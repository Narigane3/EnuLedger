import { Search } from 'lucide-react';
import { useState } from 'react';
import ItemImage from '@/components/atoms/item-image';
import LevelBadge from '@/components/atoms/level-badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { addCatalogItemToSet } from '@/domain/catalog';
import { ITEM_NAME_MAX_LENGTH } from '@/domain/sets';
import { ITEM_SEARCH_MIN_LENGTH, useItemSearch } from '@/domain/trading';

/**
 * Name field of a free line: it opens a modal with a small search engine over the catalogue items
 * that fit the slot. Picking a result fills the line (it becomes a "to buy" line linked to the
 * catalogue); the typed text can also be kept as a free name.
 */
export default function SlotItemSearch({
    setId,
    lineId,
    slotSlug,
    onFreeName,
}: {
    setId: number;
    lineId: number;
    slotSlug: string;
    onFreeName: (name: string | null) => void;
}) {
    const [open, setOpen] = useState(false);
    const [text, setText] = useState('');
    const { results, searching } = useItemSearch(open ? text : '', slotSlug);
    const term = text.trim();
    const canSearch = term.length >= ITEM_SEARCH_MIN_LENGTH;

    const close = () => {
        setOpen(false);
        setText('');
    };

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => (next ? setOpen(true) : close())}
        >
            <DialogTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    className="h-8 w-full min-w-44 justify-start font-normal text-muted-foreground"
                    aria-label="Nom de l'équipement"
                    data-test="slot-item-search"
                >
                    <Search /> Emplacement libre : rechercher
                </Button>
            </DialogTrigger>
            <DialogContent className="top-[20%] translate-y-0 sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>Rechercher un équipement</DialogTitle>
                    <DialogDescription>
                        Les propositions sont limitées aux équipements de cet
                        emplacement.
                    </DialogDescription>
                </DialogHeader>
                <Input
                    autoFocus
                    value={text}
                    maxLength={ITEM_NAME_MAX_LENGTH}
                    placeholder="Nom de l'équipement…"
                    aria-label="Rechercher un équipement"
                    autoComplete="off"
                    data-test="slot-search-input"
                    onChange={(event) => setText(event.target.value)}
                    onKeyDown={(event) => {
                        if (event.key === 'Enter' && results.length === 1) {
                            event.preventDefault();
                            document
                                .querySelector<HTMLButtonElement>(
                                    '[data-test="slot-search-result"]',
                                )
                                ?.click();
                        }
                    }}
                />
                <ul
                    role="listbox"
                    className="max-h-72 min-h-16 overflow-auto rounded-md border p-1"
                >
                    {!canSearch && (
                        <li className="px-2 py-1.5 text-sm text-muted-foreground">
                            Saisissez au moins {ITEM_SEARCH_MIN_LENGTH}{' '}
                            caractères.
                        </li>
                    )}
                    {canSearch && searching && results.length === 0 && (
                        <li className="px-2 py-1.5 text-sm text-muted-foreground">
                            Recherche…
                        </li>
                    )}
                    {canSearch && !searching && results.length === 0 && (
                        <li className="px-2 py-1.5 text-sm text-muted-foreground">
                            Aucun équipement trouvé.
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
                                className="flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-left text-sm hover:bg-accent focus-visible:bg-accent focus-visible:outline-none"
                                data-test="slot-search-result"
                                onClick={() => {
                                    if (result.catalogItemId !== null) {
                                        addCatalogItemToSet(
                                            setId,
                                            result.catalogItemId,
                                            lineId,
                                        );
                                    }

                                    close();
                                }}
                            >
                                {result.imageUrl && (
                                    <ItemImage
                                        src={result.imageUrl}
                                        alt=""
                                        className="size-8"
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
                {term !== '' && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        className="justify-start"
                        data-test="slot-free-name"
                        onClick={() => {
                            onFreeName(term);
                            close();
                        }}
                    >
                        Utiliser « {term} » comme nom libre
                    </Button>
                )}
            </DialogContent>
        </Dialog>
    );
}
