import { Head, router } from '@inertiajs/react';
import ItemImage from '@/components/atoms/item-image';
import LevelBadge from '@/components/atoms/level-badge';
import ServerSelect from '@/components/molecules/server-select';
import CompareVerdict from '@/components/organisms/compare-verdict';
import type {
    BuySide,
    CompareItem,
    CraftSide,
    Reference,
    Verdict,
} from '@/domain/production';
import { compare, index } from '@/routes/production';

type Props = {
    item: CompareItem;
    serverId: number | null;
    servers: Reference[];
    craft: CraftSide | null;
    buy: BuySide;
    verdict: Verdict;
    savings: number | null;
    planId: number | null;
};

export default function ProductionCompare({
    item,
    serverId,
    servers,
    craft,
    buy,
    verdict,
    savings,
    planId,
}: Props) {
    return (
        <>
            <Head title={`Fabriquer ou acheter : ${item.name}`} />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div className="flex items-center gap-3">
                        <ItemImage
                            src={item.imageUrl}
                            alt={item.name}
                            className="size-14"
                        />
                        <div className="space-y-1">
                            <h1 className="text-xl font-semibold tracking-tight">
                                Fabriquer ou acheter ?
                            </h1>
                            <p className="flex items-center gap-2 text-sm text-muted-foreground">
                                {item.name} <LevelBadge level={item.level} />
                            </p>
                        </div>
                    </div>
                    <ServerSelect
                        servers={servers}
                        value={serverId}
                        onChange={(next) =>
                            router.get(
                                compare.url(item.id),
                                { server: next },
                                { preserveState: true, preserveScroll: true },
                            )
                        }
                    />
                </div>

                <CompareVerdict
                    item={item}
                    serverId={serverId}
                    craft={craft}
                    buy={buy}
                    verdict={verdict}
                    savings={savings}
                    planId={planId}
                />
            </div>
        </>
    );
}

ProductionCompare.layout = (props: { item: CompareItem }) => ({
    breadcrumbs: [
        { title: 'Production', href: index() },
        { title: props.item.name, href: compare(props.item.id) },
    ],
});
