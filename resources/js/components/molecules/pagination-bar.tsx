import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';

export default function PaginationBar({
    page,
    lastPage,
    onPage,
}: {
    page: number;
    lastPage: number;
    onPage: (page: number) => void;
}) {
    if (lastPage <= 1) {
        return null;
    }

    return (
        <nav
            className="flex items-center justify-center gap-3"
            aria-label="Pagination"
        >
            <Button
                variant="outline"
                size="sm"
                disabled={page <= 1}
                onClick={() => onPage(page - 1)}
            >
                <ChevronLeft className="size-4" />
                Précédent
            </Button>
            <span className="text-sm text-muted-foreground">
                Page {page} / {lastPage}
            </span>
            <Button
                variant="outline"
                size="sm"
                disabled={page >= lastPage}
                onClick={() => onPage(page + 1)}
            >
                Suivant
                <ChevronRight className="size-4" />
            </Button>
        </nav>
    );
}
