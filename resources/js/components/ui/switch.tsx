import { cn } from '@/lib/utils';

export function Switch({
    checked,
    onCheckedChange,
    label,
    disabled,
}: {
    checked: boolean;
    onCheckedChange: (checked: boolean) => void;
    label: string;
    disabled?: boolean;
}) {
    return (
        <button
            type="button"
            role="switch"
            aria-checked={checked}
            aria-label={label}
            disabled={disabled}
            onClick={() => onCheckedChange(!checked)}
            className="inline-flex size-11 items-center justify-center rounded-md disabled:opacity-50"
        >
            <span
                className={cn(
                    'flex h-6.5 w-11 rounded-pill border p-0.5 transition-colors',
                    checked
                        ? 'justify-end border-green-bright bg-green-bright'
                        : 'border-line bg-soft',
                )}
            >
                <span
                    className={cn(
                        'size-5 rounded-pill',
                        checked ? 'bg-on-green' : 'bg-line',
                    )}
                />
            </span>
        </button>
    );
}
