import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

const control =
    'min-h-11 w-full min-w-0 rounded-md border bg-surface px-3 py-2 text-base text-ink disabled:opacity-50 md:text-ui';

export function Input({ className, ...props }: ComponentProps<'input'>) {
    return <input className={cn(control, className)} {...props} />;
}

export function Textarea({ className, ...props }: ComponentProps<'textarea'>) {
    return <textarea rows={3} className={cn(control, className)} {...props} />;
}

/** A native select: right for the keyboard and for a phone. */
export function Select({ className, ...props }: ComponentProps<'select'>) {
    return <select className={cn(control, className)} {...props} />;
}
