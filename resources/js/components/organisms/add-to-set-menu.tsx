import { ChevronDown, Plus } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    addCatalogItemToSet,
    addGameSetToSet,
    addToSetLabel,
    groupSetsByCharacter,
} from '@/domain/catalog';
import type { MySet, TargetSet } from '@/domain/catalog';

type Props = {
    kind: 'item' | 'game-set';
    /** Catalogue item id, or panoplie id. */
    id: number;
    mySets: MySet[];
    /** "Add to set" mode: one click adds to this set. */
    targetSet?: TargetSet | null;
    inTargetSet?: boolean;
    size?: 'sm' | 'default';
    label?: string;
};

export default function AddToSetMenu({
    kind,
    id,
    mySets,
    targetSet = null,
    inTargetSet = false,
    size = 'sm',
    label,
}: Props) {
    const add = (setId: number) =>
        kind === 'item'
            ? addCatalogItemToSet(setId, id)
            : addGameSetToSet(setId, id);

    if (targetSet) {
        return (
            <Button
                size={size}
                disabled={inTargetSet}
                data-test="add-to-target-set"
                onClick={() => add(targetSet.id)}
            >
                <Plus />
                {inTargetSet
                    ? "Déjà dans l'ensemble"
                    : addToSetLabel(targetSet.name)}
            </Button>
        );
    }

    if (mySets.length === 0) {
        return (
            <Button
                size={size}
                variant="outline"
                disabled
                title="Créez d'abord un ensemble sur la fiche d'un personnage"
            >
                <Plus />
                {label ?? 'Ajouter à un ensemble'}
            </Button>
        );
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button size={size} variant="outline" data-test="add-to-set">
                    <Plus />
                    {label ?? 'Ajouter à un ensemble'}
                    <ChevronDown />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="end"
                className="max-h-80 overflow-y-auto"
            >
                {groupSetsByCharacter(mySets).map((group, index) => (
                    <DropdownMenuGroup key={group.characterName}>
                        {index > 0 && <DropdownMenuSeparator />}
                        <DropdownMenuLabel>
                            {group.characterName}
                        </DropdownMenuLabel>
                        {group.sets.map((set) => (
                            <DropdownMenuItem
                                key={set.id}
                                onSelect={() => add(set.id)}
                            >
                                {set.name}
                            </DropdownMenuItem>
                        ))}
                    </DropdownMenuGroup>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
