import type { ReactNode } from 'react';
import { useEffect, useRef, useState } from 'react';
import { cn } from '@/lib/utils';

export const STAGE_WIDTH = 1920;
export const STAGE_HEIGHT = 1080;

/**
 * A sheet of a fixed size, made larger or smaller as a whole. That way every
 * screen has the same amount on it, whatever its resolution is.
 */
export default function Stage({
    isDark = false,
    className,
    children,
}: {
    isDark?: boolean;
    className?: string;
    children: ReactNode;
}) {
    const room = useRef<HTMLDivElement>(null);
    const [scale, setScale] = useState(0);

    useEffect(() => {
        const observer = new ResizeObserver(([{ contentRect }]) =>
            setScale(
                Math.min(
                    contentRect.width / STAGE_WIDTH,
                    contentRect.height / STAGE_HEIGHT,
                ),
            ),
        );
        observer.observe(room.current!);

        return () => observer.disconnect();
    }, []);

    return (
        <div
            ref={room}
            data-theme={isDark ? 'dark' : 'light'}
            className="fixed inset-0 flex items-center justify-center overflow-hidden bg-ground"
        >
            <div
                className="shrink-0"
                style={{
                    width: STAGE_WIDTH * scale,
                    height: STAGE_HEIGHT * scale,
                }}
            >
                <main
                    className={cn(
                        'relative origin-top-left bg-ground text-[30px] leading-[1.35] text-ink',
                        className,
                    )}
                    style={{
                        width: STAGE_WIDTH,
                        height: STAGE_HEIGHT,
                        transform: `scale(${scale})`,
                    }}
                >
                    {children}
                </main>
            </div>
        </div>
    );
}
