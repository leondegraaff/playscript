import { cn } from '@/lib/utils';

/** A QR code, always dark on light: a camera has to read it. */
export default function QrImage({
    code: { size, path },
    label,
    className,
}: {
    code: { size: number; path: string };
    label: string;
    className?: string;
}) {
    return (
        <svg
            viewBox={`-3 -3 ${size + 6} ${size + 6}`}
            role="img"
            aria-label={label}
            shapeRendering="crispEdges"
            className={cn('bg-print-paper', className)}
        >
            <path d={path} fill="var(--print-ink)" />
        </svg>
    );
}
