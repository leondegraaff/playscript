import type { DragEvent } from 'react';
import { useState } from 'react';

/** Dragging one thing of a list to the place of another. */
export function useReorder(onMove: (from: number, to: number) => void) {
    const [from, setFrom] = useState<number | null>(null);
    const [over, setOver] = useState<number | null>(null);
    const stop = () => {
        setFrom(null);
        setOver(null);
    };

    return {
        isDragged: (index: number) => from === index,
        isTarget: (index: number) =>
            from !== null && over === index && from !== index,
        handlers: (index: number) => ({
            onDragStart: (event: DragEvent) => {
                event.dataTransfer.effectAllowed = 'move';
                setFrom(index);
            },
            onDragEnd: stop,
            onDragOver: (event: DragEvent) => {
                if (from !== null) {
                    event.preventDefault();
                    setOver(index);
                }
            },
            onDrop: (event: DragEvent) => {
                event.preventDefault();

                if (from !== null && from !== index) {
                    onMove(from, index);
                }

                stop();
            },
        }),
    };
}
