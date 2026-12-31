import type { Point } from '@/lib/relations';
import { strokes } from '@/lib/relations';
import { cn } from '@/lib/utils';
import type { RelationKind } from '@/types';

const looks: Record<RelationKind, string> = {
    family: 'stroke-(--mark-set) stroke-[2.2]',
    love: 'stroke-(--mark-prop) stroke-[3]',
    friendship: 'stroke-green-bright stroke-[4]',
    work: 'stroke-(--mark-sound) stroke-[2.2] [stroke-dasharray:9_6]',
    conflict: 'stroke-(--mark-light) stroke-[2.2]',
    other: 'stroke-ink stroke-[2.6] [stroke-dasharray:0.1_7]',
};

/** Between two points, in the colour and the shape of its kind. */
export default function RelationLine({
    kind,
    from,
    to,
    width,
}: {
    /** Null for who is on stage together. */
    kind: RelationKind | null;
    from: Point;
    to: Point;
    width?: number;
}) {
    return strokes(kind, from, to).map((path) => (
        <path
            key={path}
            d={path}
            strokeWidth={width}
            className={cn(
                'fill-none [stroke-linecap:round] [stroke-linejoin:round]',
                kind ? looks[kind] : 'stroke-muted opacity-75',
            )}
        />
    ));
}

/** What the line of a kind looks like. */
export function RelationSample({ kind }: { kind: RelationKind }) {
    return (
        <svg
            viewBox="0 0 34 14"
            aria-hidden="true"
            className="h-3.5 w-8.5 shrink-0"
        >
            <RelationLine
                kind={kind}
                from={{ x: 2, y: 7 }}
                to={{ x: 32, y: 7 }}
            />
        </svg>
    );
}
