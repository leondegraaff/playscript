import { Slot } from '@radix-ui/react-slot';
import { cva } from 'class-variance-authority';
import type { VariantProps } from 'class-variance-authority';
import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

const buttonVariants = cva(
    'inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-md px-4 py-2 text-ui font-semibold disabled:pointer-events-none disabled:opacity-50 [&_svg]:size-4 [&_svg]:shrink-0',
    {
        variants: {
            variant: {
                /** The main action of a screen: one at most. */
                default: 'border bg-green text-on-green shadow-button',
                outline: 'border bg-surface hover:bg-soft',
                /** What was picked out of a row of buttons. */
                chosen: 'border border-slate bg-slate text-on-slate',
                refused:
                    'border border-negative bg-negative text-on-slate',
                ghost: 'hover:bg-soft',
                destructive:
                    'border border-negative-fg bg-negative-bg text-negative-fg',
            },
            size: {
                default: '',
                icon: 'w-11 px-0',
            },
        },
        defaultVariants: { variant: 'default', size: 'default' },
    },
);

export function Button({
    className,
    variant,
    size,
    asChild = false,
    ...props
}: ComponentProps<'button'> &
    VariantProps<typeof buttonVariants> & { asChild?: boolean }) {
    const Component = asChild ? Slot : 'button';

    return (
        <Component
            className={cn(buttonVariants({ variant, size }), className)}
            {...props}
        />
    );
}
