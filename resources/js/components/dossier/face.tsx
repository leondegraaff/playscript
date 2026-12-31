import { cn } from '@/lib/utils';
import type { CharacterKind } from '@/types';

const sizes = {
    small: 'size-10 text-body',
    medium: 'size-12 text-lg',
    large: 'size-16 text-2xl md:size-21 md:text-4xl',
};

/** The portrait, or else the first letter. */
export default function Face({
    name,
    kind,
    portrait = null,
    size = 'medium',
}: {
    name: string;
    kind: CharacterKind;
    portrait?: string | null;
    size?: keyof typeof sizes;
}) {
    return (
        <span
            aria-hidden="true"
            className={cn(
                'grid shrink-0 place-items-center overflow-hidden rounded-full border font-serif font-semibold',
                kind === 'lead' ? 'bg-slate text-on-slate' : 'bg-surface',
                sizes[size],
            )}
        >
            {portrait ? (
                <img
                    src={portrait}
                    alt=""
                    draggable={false}
                    className="size-full object-cover"
                />
            ) : (
                Array.from(name)[0]?.toUpperCase()
            )}
        </span>
    );
}
