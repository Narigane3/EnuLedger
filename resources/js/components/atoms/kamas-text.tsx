import { formatKamas } from '@/domain/sets';

export default function KamasText({ value }: { value: number | null }) {
    return (
        <span className="tabular-nums">
            {value === null ? '—' : formatKamas(value)}
        </span>
    );
}
