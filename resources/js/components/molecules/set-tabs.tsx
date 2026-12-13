import { Link } from '@inertiajs/react';
import { show } from '@/routes/sets';
import { show as showStats } from '@/routes/sets/stats';
import { cn } from '@/lib/utils';

const TABS = [
    { key: 'equipment', label: 'Équipement' },
    { key: 'stats', label: 'Statistiques' },
] as const;

export type SetTab = (typeof TABS)[number]['key'];

/** Tab bar shared by the set pages: the lines, and the statistics. */
export default function SetTabs({
    setId,
    active,
}: {
    setId: number;
    active: SetTab;
}) {
    return (
        <nav
            className="flex gap-1 border-b"
            aria-label="Sections de l'ensemble"
        >
            {TABS.map((tab) => (
                <Link
                    key={tab.key}
                    href={
                        tab.key === 'equipment' ? show(setId) : showStats(setId)
                    }
                    aria-current={tab.key === active ? 'page' : undefined}
                    data-test={`tab-${tab.key}`}
                    className={cn(
                        '-mb-px border-b-2 px-3 py-2 text-sm font-medium',
                        tab.key === active
                            ? 'border-primary text-foreground'
                            : 'border-transparent text-muted-foreground hover:text-foreground',
                    )}
                >
                    {tab.label}
                </Link>
            ))}
        </nav>
    );
}
