import { Badge } from '@/components/ui/badge';

/** Some ingredient has no price yet: the cost shown is a lower bound, not a real cost. */
export default function IncompleteBadge() {
    return (
        <Badge
            variant="outline"
            className="border-amber-500 text-amber-700 dark:text-amber-400"
        >
            Incomplet
        </Badge>
    );
}
