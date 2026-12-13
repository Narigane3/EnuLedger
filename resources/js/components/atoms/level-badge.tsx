import { Badge } from '@/components/ui/badge';
import { levelLabel } from '@/domain/catalog';

export default function LevelBadge({ level }: { level: number }) {
    return <Badge variant="outline">{levelLabel(level)}</Badge>;
}
