import type { ReactNode } from 'react';
import Heading from '@/components/heading';

/** A titled list of trashed items with its empty state. */
export default function TrashSection({
    title,
    description,
    empty,
    count,
    children,
}: {
    title: string;
    description: string;
    empty: string;
    count: number;
    children: ReactNode;
}) {
    return (
        <section className="space-y-3">
            <Heading variant="small" title={title} description={description} />
            {count === 0 ? (
                <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">
                    {empty}
                </p>
            ) : (
                <ul className="space-y-2">{children}</ul>
            )}
        </section>
    );
}
