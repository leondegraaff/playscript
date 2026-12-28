import type { DragEvent } from 'react';
import { useState } from 'react';
import type { Place } from '@/lib/ideas';
import { isSame } from '@/lib/ideas';

type Target = { place: Place; before: number | null };

/** Dragging an idea in front of another one, or to the end of a pile. */
export function useIdeaDrag(
    onDrop: (id: number, place: Place, before: number | null) => void,
) {
    const [dragged, setDragged] = useState<number | null>(null);
    const [target, setTarget] = useState<Target | null>(null);
    const stop = () => {
        setDragged(null);
        setTarget(null);
    };

    /** Of the idea under the pointer, by the id of its card. */
    const beforeOf = (event: DragEvent): number | null =>
        Number(
            (event.target as Element)
                .closest('article[id^=idea-]')
                ?.id.slice('idea-'.length),
        ) || null;

    return {
        dragged,
        isTarget: (place: Place, before: number | null) =>
            target !== null &&
            target.before === before &&
            before !== dragged &&
            isSame(target.place, place),
        card: (id: number) => ({
            onDragStart: (event: DragEvent) => {
                event.dataTransfer.effectAllowed = 'move';
                setDragged(id);
            },
            onDragEnd: stop,
        }),
        pile: (place: Place) => ({
            onDragOver: (event: DragEvent) => {
                if (dragged === null) {
                    return;
                }

                event.preventDefault();
                const before = beforeOf(event);

                if (target?.before !== before || !isSame(target.place, place)) {
                    setTarget({ place, before });
                }
            },
            onDrop: (event: DragEvent) => {
                event.preventDefault();
                const before = beforeOf(event);

                if (dragged !== null && before !== dragged) {
                    onDrop(dragged, place, before);
                }

                stop();
            },
        }),
    };
}
