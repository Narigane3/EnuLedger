import { Link2, Link2Off } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { describeCatalogMatch } from '@/domain/import';
import type { ImportDraftLine } from '@/domain/import';

/** "Lié : <item>" chip with a toggle to drop (or restore) the catalogue link proposed by the server. */
export default function CatalogMatchChip({
    line,
    onToggle,
}: {
    line: ImportDraftLine;
    onToggle: () => void;
}) {
    const label = describeCatalogMatch(line);

    if (label === null) {
        return (
            <span className="text-xs text-muted-foreground">
                Pas de correspondance
            </span>
        );
    }

    return (
        <div className="flex items-center gap-1">
            <Badge variant={line.linked ? 'secondary' : 'outline'}>
                {line.linked ? <Link2 /> : <Link2Off />}
                {label}
            </Badge>
            <Button
                type="button"
                size="sm"
                variant="ghost"
                onClick={onToggle}
                data-test="toggle-catalog-link"
            >
                {line.linked ? 'Délier' : 'Relier'}
            </Button>
        </div>
    );
}
