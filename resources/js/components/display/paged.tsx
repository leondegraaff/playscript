import type { ReactNode } from 'react';
import { useEffect, useRef, useState } from 'react';
import { cn } from '@/lib/utils';

/**
 * As much as fits, in the middle; the rest is on the next pages. The browser
 * makes columns as wide as the room is, and one of those is a page.
 */
export default function Paged({
    page,
    onPages,
    className,
    children,
}: {
    /** From 0. Who has fewer pages than another one next to it, stays at the last. */
    page: number;
    onPages: (count: number) => void;
    className?: string;
    children: ReactNode;
}) {
    const room = useRef<HTMLDivElement>(null);
    const [{ width, height, count }, setSize] = useState({
        width: 0,
        height: 0,
        count: 1,
    });

    useEffect(() => {
        const outer = room.current!;
        const inner = outer.firstElementChild as HTMLElement;
        const measure = () =>
            setSize((now) => {
                const next = {
                    width: outer.clientWidth,
                    height: outer.clientHeight,
                    count: Math.max(
                        1,
                        Math.round(inner.scrollWidth / outer.clientWidth),
                    ),
                };

                return next.width === now.width &&
                    next.height === now.height &&
                    next.count === now.count
                    ? now
                    : next;
            });
        const observer = new ResizeObserver(measure);
        observer.observe(outer);
        observer.observe(inner);
        // Words that change without the room changing.
        const changes = new MutationObserver(measure);
        changes.observe(inner, {
            childList: true,
            characterData: true,
            subtree: true,
        });

        return () => {
            observer.disconnect();
            changes.disconnect();
        };
    }, []);

    useEffect(() => onPages(count), [count, onPages]);

    return (
        <div
            ref={room}
            className={cn(
                'flex min-h-0 min-w-0 items-center overflow-hidden',
                className,
            )}
        >
            <div
                className="w-full gap-0 [column-fill:auto]"
                style={{
                    columnWidth: width || undefined,
                    maxHeight: height || undefined,
                    transform: `translateX(-${Math.min(page, count - 1) * width}px)`,
                }}
            >
                {children}
            </div>
        </div>
    );
}
