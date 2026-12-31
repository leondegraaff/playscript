import { Lock } from 'lucide-react';
import type { PointerEvent } from 'react';
import { useCallback, useRef, useState } from 'react';
import Face from '@/components/dossier/face';
import RelationLine from '@/components/dossier/relation-line';
import type { Point, Spot, Spots } from '@/lib/relations';
import { aside, placeWords } from '@/lib/relations';
import { cn } from '@/lib/utils';
import type { DossierPerson, RelationKind } from '@/types';

export type WebLine = {
    key: string | number;
    a: number;
    b: number;
    kind: RelationKind | null;
    text: string;
    width?: number;
    isHidden?: boolean;
};

/** A pointer that moves less than this only clicks. */
const CLICK = 6;
/** Half of the widest name. */
const ROOM = 58;
/** Below this width the words are only in the list. */
const NARROW = 560;

/**
 * Everyone as a circle, with lines between them. Whatever it shows is in the
 * list next to it as well.
 */
export default function RelationWeb({
    label,
    people,
    lines,
    arrangeFor,
    moved = {},
    picked = null,
    hasWords = true,
    size: faceSize = 'medium',
    onPick,
    onMove,
    className,
}: {
    label: string;
    people: DossierPerson[];
    lines: WebLine[];
    /** Where everyone stands, for the width at a height of one. */
    arrangeFor: (aspect: number) => Spots;
    /** Dragged by hand. */
    moved?: Spots;
    picked?: number | null;
    hasWords?: boolean;
    size?: 'small' | 'medium';
    onPick: (id: number) => void;
    onMove?: (id: number, spot: Spot) => void;
    className?: string;
}) {
    const [size, setSize] = useState({ width: 0, height: 0 });
    const web = useRef<HTMLDivElement | null>(null);
    const drag = useRef<{ id: number; from: Point; isFar: boolean } | null>(
        null,
    );
    const measure = useCallback((element: HTMLDivElement | null) => {
        web.current = element;

        if (element === null) {
            return;
        }

        const observer = new ResizeObserver(() =>
            setSize({
                width: element.clientWidth,
                height: element.clientHeight,
            }),
        );
        observer.observe(element);

        return () => observer.disconnect();
    }, []);

    const isReady = size.width > 0;
    const spots = isReady
        ? { ...arrangeFor(size.width / size.height), ...moved }
        : {};
    const at = (id: number): Point => {
        const [x, y] = spots[id] ?? [50, 50];

        return {
            // A name at the edge has to be read too.
            x: Math.min(
                size.width - ROOM,
                Math.max(ROOM, (x / 100) * size.width),
            ),
            y: (y / 100) * size.height,
        };
    };
    const isNear = ({ a, b }: { a: number; b: number }) =>
        picked === null || a === picked || b === picked;
    const near = new Set(lines.filter(isNear).flatMap(({ a, b }) => [a, b]));
    const drawn = lines.map((line) => {
        const same = lines.filter(({ a, b }) => a === line.a && b === line.b);
        const [from, to] = aside(
            at(line.a),
            at(line.b),
            same.indexOf(line),
            same.length,
        );

        return { ...line, from, to, isDim: !isNear(line) };
    });
    const told =
        hasWords && size.width >= NARROW
            ? drawn.filter(({ isDim, text }) => !isDim && text)
            : [];
    const words = placeWords(
        told.map(({ isHidden, text, ...line }) => ({
            ...line,
            // The lock takes some room too.
            text: isHidden ? `${text}   ` : text,
        })),
        people.map(({ id }) => at(id)),
        size,
    );

    const start = (event: PointerEvent, id: number) => {
        if (onMove && event.button === 0) {
            event.currentTarget.setPointerCapture(event.pointerId);
            drag.current = {
                id,
                from: { x: event.clientX, y: event.clientY },
                isFar: false,
            };
        }
    };
    const move = (event: PointerEvent) => {
        const now = drag.current;

        if (!now || !web.current) {
            return;
        }

        now.isFar ||=
            Math.hypot(
                event.clientX - now.from.x,
                event.clientY - now.from.y,
            ) >= CLICK;

        if (now.isFar) {
            const box = web.current.getBoundingClientRect();
            const within = (value: number) =>
                Math.min(94, Math.max(6, value * 100));
            onMove?.(now.id, [
                within((event.clientX - box.x) / box.width),
                within((event.clientY - box.y) / box.height),
            ]);
        }
    };

    return (
        <div
            ref={measure}
            role="group"
            aria-label={label}
            className={cn('relative min-w-0 overflow-hidden', className)}
        >
            {isReady && (
                <>
                    <svg
                        width={size.width}
                        height={size.height}
                        aria-hidden="true"
                        className="absolute inset-0"
                    >
                        {drawn.map(({ key, kind, from, to, width, isDim }) => (
                            <g key={key} className={cn(isDim && 'opacity-15')}>
                                <RelationLine
                                    kind={kind}
                                    from={from}
                                    to={to}
                                    width={width}
                                />
                            </g>
                        ))}
                    </svg>
                    {told.map(({ key, text, isHidden }, index) => {
                        const place = words[index];

                        return (
                            place && (
                                <span
                                    key={key}
                                    aria-hidden="true"
                                    style={{ left: place.x, top: place.y }}
                                    className="pointer-events-none absolute inline-flex -translate-1/2 items-center gap-1 rounded-sm border border-soft bg-ground px-2 py-0.5 text-caption whitespace-nowrap"
                                >
                                    {isHidden && <Lock className="size-3" />}
                                    {text}
                                </span>
                            )
                        );
                    })}
                    {people.map(({ id, name, kind, portrait }) => {
                        const { x, y } = at(id);

                        return (
                            <button
                                key={id}
                                type="button"
                                aria-pressed={picked === id}
                                style={{ left: x, top: y }}
                                onPointerDown={(event) => start(event, id)}
                                onPointerMove={move}
                                onPointerCancel={() => {
                                    drag.current = null;
                                }}
                                onClick={() => {
                                    const wasDragged = drag.current?.isFar;
                                    drag.current = null;

                                    if (!wasDragged) {
                                        onPick(id);
                                    }
                                }}
                                className={cn(
                                    'absolute grid min-w-14 -translate-x-1/2 -translate-y-6 justify-items-center gap-0.5 rounded-lg p-0.5',
                                    onMove && 'touch-none',
                                    picked !== null &&
                                        picked !== id &&
                                        !near.has(id) &&
                                        'opacity-40',
                                )}
                            >
                                <span
                                    className={cn(
                                        'rounded-full',
                                        picked === id &&
                                            'outline-3 outline-offset-2 outline-green-bright',
                                    )}
                                >
                                    <Face
                                        name={name}
                                        kind={kind}
                                        portrait={portrait}
                                        size={faceSize}
                                    />
                                </span>
                                <span className="max-w-28 truncate rounded-sm bg-paper px-1.5 text-small font-semibold">
                                    {name}
                                </span>
                            </button>
                        );
                    })}
                </>
            )}
        </div>
    );
}
