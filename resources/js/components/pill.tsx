import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

const tones = {
    positive: 'bg-tint text-green-text',
    quiet: 'border font-normal text-muted',
    negative: 'bg-negative-bg text-negative-fg',
    outline: 'border font-normal',
};

/** A small label for a state or a kind. */
export default function Pill({
    tone,
    children,
}: {
    tone: keyof typeof tones;
    children: ReactNode;
}) {
    return (
        <span
            className={cn(
                'inline-block rounded-sm px-2.5 py-0.5 text-caption font-semibold whitespace-nowrap',
                tones[tone],
            )}
        >
            {children}
        </span>
    );
}
