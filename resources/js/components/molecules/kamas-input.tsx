import { useEffect, useState } from 'react';
import { Input } from '@/components/ui/input';
import { formatKamas, parseKamas } from '@/domain/sets';

/** Free-text kama field ("90k", "1,2m", "1 295 000 K"). Commits an integer (or null) on blur. */
export default function KamasInput({
    value,
    onCommit,
    label,
}: {
    value: number | null;
    onCommit: (value: number | null) => void;
    label: string;
}) {
    const [text, setText] = useState(formatKamas(value));
    const [invalid, setInvalid] = useState(false);

    useEffect(() => {
        setText(formatKamas(value));
        setInvalid(false);
    }, [value]);

    function commit() {
        if (text.trim() === '') {
            setInvalid(false);

            if (value !== null) {
                onCommit(null);
            }

            return;
        }

        const parsed = parseKamas(text);

        if (parsed === null) {
            setInvalid(true);

            return;
        }

        setInvalid(false);
        setText(formatKamas(parsed));

        if (parsed !== value) {
            onCommit(parsed);
        }
    }

    return (
        <Input
            value={text}
            onChange={(event) => setText(event.target.value)}
            onBlur={commit}
            onKeyDown={(event) =>
                event.key === 'Enter' && event.currentTarget.blur()
            }
            aria-label={label}
            aria-invalid={invalid}
            inputMode="text"
            placeholder="—"
            className="h-8 w-32 text-right tabular-nums"
        />
    );
}
