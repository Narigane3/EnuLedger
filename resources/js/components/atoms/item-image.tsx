import { useState } from 'react';
import { ITEM_PLACEHOLDER_URL } from '@/domain/catalog';
import { cn } from '@/lib/utils';

/** Item picture served by the application; falls back to a placeholder if it cannot load. */
export default function ItemImage({
    src,
    alt,
    className,
}: {
    src: string;
    alt: string;
    className?: string;
}) {
    const [failed, setFailed] = useState(false);

    return (
        <img
            src={failed ? ITEM_PLACEHOLDER_URL : src}
            alt={alt}
            loading="lazy"
            onError={() => setFailed(true)}
            className={cn(
                'size-16 shrink-0 rounded-md object-contain',
                className,
            )}
        />
    );
}
