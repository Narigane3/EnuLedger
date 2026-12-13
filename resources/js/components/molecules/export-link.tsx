import { Download } from 'lucide-react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';

/** Plain download link (a CSV file is not an Inertia visit). */
export default function ExportLink({
    href,
    children = 'Exporter (CSV)',
}: {
    href: string;
    children?: ReactNode;
}) {
    return (
        <Button variant="secondary" asChild>
            <a href={href} download data-test="export-csv">
                <Download /> {children}
            </a>
        </Button>
    );
}
