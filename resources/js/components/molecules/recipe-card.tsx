import { Link } from '@inertiajs/react';
import { useState } from 'react';
import ItemImage from '@/components/atoms/item-image';
import LevelBadge from '@/components/atoms/level-badge';
import Tag from '@/components/atoms/tag';
import ServerSelect from '@/components/molecules/server-select';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { createPlan } from '@/domain/production';
import type { RecipeItem, Reference } from '@/domain/production';
import { compare } from '@/routes/production';

export default function RecipeCard({
    item,
    servers,
}: {
    item: RecipeItem;
    servers: Reference[];
}) {
    const [serverId, setServerId] = useState<number | null>(
        servers[0]?.id ?? null,
    );

    return (
        <Card data-test="recipe-card">
            <CardContent className="space-y-3">
                <div className="flex items-start gap-3">
                    <ItemImage
                        src={item.imageUrl}
                        alt={item.name}
                        className="size-12"
                    />
                    <div className="min-w-0 space-y-1">
                        <p className="truncate font-medium">{item.name}</p>
                        <div className="flex flex-wrap items-center gap-1">
                            <LevelBadge level={item.level} />
                            <Tag>{item.type}</Tag>
                            {item.profession && <Tag>{item.profession}</Tag>}
                        </div>
                        <p className="text-xs text-muted-foreground">
                            {item.ingredientsCount} ingrédient
                            {item.ingredientsCount > 1 ? 's' : ''}
                        </p>
                    </div>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <ServerSelect
                        servers={servers}
                        value={serverId}
                        onChange={setServerId}
                    />
                    <Button
                        size="sm"
                        disabled={serverId === null}
                        onClick={() =>
                            serverId !== null && createPlan(item.id, serverId)
                        }
                    >
                        Créer un plan
                    </Button>
                    <Button variant="outline" size="sm" asChild>
                        <Link
                            href={compare(item.id, {
                                query:
                                    serverId === null
                                        ? {}
                                        : { server: serverId },
                            })}
                        >
                            Fabriquer ou acheter ?
                        </Link>
                    </Button>
                </div>
            </CardContent>
        </Card>
    );
}
