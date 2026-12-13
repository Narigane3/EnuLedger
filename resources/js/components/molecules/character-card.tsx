import { Link } from '@inertiajs/react';
import Tag from '@/components/atoms/tag';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { Character } from '@/domain/characters';
import { show } from '@/routes/characters';

export default function CharacterCard({ character }: { character: Character }) {
    return (
        <Link href={show(character.id)} prefetch className="block">
            <Card className="transition-colors hover:bg-accent/40">
                <CardHeader>
                    <CardTitle>{character.name}</CardTitle>
                </CardHeader>
                <CardContent className="flex flex-wrap gap-2">
                    <Tag>{character.breedClass.name}</Tag>
                    <Tag>{character.server.name}</Tag>
                </CardContent>
            </Card>
        </Link>
    );
}
