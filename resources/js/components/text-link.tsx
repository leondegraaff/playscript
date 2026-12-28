import { Link } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

export default function TextLink({
    className,
    ...props
}: ComponentProps<typeof Link>) {
    return (
        <Link
            className={cn(
                'inline-flex min-h-11 items-center font-semibold underline underline-offset-4',
                className,
            )}
            {...props}
        />
    );
}
