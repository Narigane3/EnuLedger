import { X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import type { TargetSet } from '@/domain/catalog';

/** Shown while the catalogue is in "add to set" mode. */
export default function CatalogTargetBanner({
    targetSet,
    onLeave,
}: {
    targetSet: TargetSet;
    onLeave: () => void;
}) {
    return (
        <div
            role="status"
            className="flex flex-wrap items-center justify-between gap-2 rounded-md border border-primary/40 bg-primary/5 p-3 text-sm"
            data-test="target-banner"
        >
            <p>
                Ajout à l&apos;ensemble <strong>{targetSet.name}</strong> de{' '}
                <strong>{targetSet.characterName}</strong> : chaque bouton «
                Ajouter » place l&apos;item dans cet ensemble.
            </p>
            <Button variant="outline" size="sm" onClick={onLeave}>
                <X /> Quitter ce mode
            </Button>
        </div>
    );
}
