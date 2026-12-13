import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import SetTabs from '@/components/molecules/set-tabs';
import CharacteristicsForm from '@/components/organisms/characteristics-form';
import CharacteristicsTable from '@/components/organisms/characteristics-table';
import ConstraintsPanel from '@/components/organisms/constraints-panel';
import LevelPanel from '@/components/organisms/level-panel';
import PanopliesPanel from '@/components/organisms/panoplies-panel';
import SnapshotsHistory from '@/components/organisms/snapshots-history';
import StatsViewControls from '@/components/organisms/stats-view-controls';
import type { Character } from '@/domain/characters';
import type {
    CharacteristicRow,
    SetStatsData,
    StatOptions,
    StatSnapshot,
    StatsSetSettings,
} from '@/domain/stats';
import { bannerMessage } from '@/domain/stats';
import { index, show as showCharacter } from '@/routes/characters';
import { show } from '@/routes/sets';
import { show as showStats } from '@/routes/sets/stats';

type Props = {
    character: Character;
    set: StatsSetSettings;
    stats: SetStatsData;
    characteristics: CharacteristicRow[];
    snapshots: StatSnapshot[];
    statOptions: StatOptions;
};

function Section({
    title,
    description,
    children,
}: {
    title: string;
    description?: string;
    children: React.ReactNode;
}) {
    return (
        <section className="space-y-3">
            <div>
                <h2 className="text-sm font-medium">{title}</h2>
                {description && (
                    <p className="text-xs text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>
            {children}
        </section>
    );
}

export default function SetsStats({
    character,
    set,
    stats,
    characteristics,
    snapshots,
    statOptions,
}: Props) {
    return (
        <>
            <Head title={`Statistiques · ${set.name}`} />

            <div className="space-y-6 p-4">
                <Heading
                    title={set.name}
                    description={`Statistiques de ${character.name}`}
                />

                <SetTabs setId={set.id} active="stats" />

                <StatsViewControls
                    setId={set.id}
                    view={stats.view}
                    valueMode={stats.valueMode}
                />

                {stats.unlinkedCount > 0 && (
                    <p
                        className="text-sm text-muted-foreground"
                        data-test="unlinked-hint"
                    >
                        {stats.unlinkedCount} ligne
                        {stats.unlinkedCount > 1 ? 's' : ''} sans données du
                        catalogue : elle
                        {stats.unlinkedCount > 1 ? 's ne' : ' ne'} comptent pas
                        dans les totaux.
                    </p>
                )}

                <LevelPanel set={set} level={stats.level} />

                <Section
                    title="Caractéristiques"
                    description="Base + parchemins + bonus manuels + items + bonus de panoplie"
                >
                    <CharacteristicsTable
                        totals={stats.totals}
                        constraints={stats.constraints}
                        setId={set.id}
                        referenceLevel={stats.level.reference}
                    />
                </Section>

                <Section
                    title="Mes points"
                    description="Points de base, parchemins et bonus que le catalogue ne connaît pas (exo, bonus temporaires)"
                >
                    <CharacteristicsForm
                        setId={set.id}
                        rows={characteristics}
                        options={statOptions}
                    />
                </Section>

                <Section title="Panoplies">
                    <PanopliesPanel
                        panoplies={stats.panoplies}
                        setId={set.id}
                    />
                </Section>

                <Section
                    title={
                        stats.failing > 0
                            ? `Contraintes · ${bannerMessage(stats.failing)}`
                            : 'Contraintes'
                    }
                    description="Conditions d'équipement évaluées avec le niveau de référence et les caractéristiques totales, sans compter l'item évalué. Ces alertes n'empêchent jamais d'enregistrer."
                >
                    <ConstraintsPanel
                        constraints={stats.constraints}
                        setId={set.id}
                        referenceLevel={stats.level.reference}
                    />
                </Section>

                <Section
                    title="Historique"
                    description="Un instantané à chaque modification de l'ensemble"
                >
                    <SnapshotsHistory snapshots={snapshots} />
                </Section>
            </div>
        </>
    );
}

SetsStats.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Personnages', href: index() },
        {
            title: props.character.name,
            href: showCharacter(props.character.id),
        },
        { title: props.set.name, href: show(props.set.id) },
        { title: 'Statistiques', href: showStats(props.set.id) },
    ],
});
