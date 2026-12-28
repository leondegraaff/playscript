import { usePage } from '@inertiajs/react';
import { cn } from '@/lib/utils';

/** The icon with the name of the installation, a name like 'TwoWords' in two colours as in the logo. */
export default function Brand({ className }: { className?: string }) {
    const { name } = usePage().props;
    const [, first, second] = /^(\p{Lu}\p{Ll}+)(\p{Lu}\p{Ll}+)$/u.exec(
        name,
    ) ?? [null, name, null];

    return (
        <p
            className={cn(
                'flex items-center gap-2 font-serif text-lg font-semibold',
                className,
            )}
        >
            <img src="/favicon.svg" alt="" className="size-[1.75em]" />
            <span>
                {first}
                {second && (
                    <span className="font-sans text-green-text">{second}</span>
                )}
            </span>
        </p>
    );
}
