import type { InertiaLinkProps } from '@inertiajs/react';
import { clsx } from 'clsx';
import type { ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';
import { region } from '@/lib/i18n';

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export function toUrl(url: NonNullable<InertiaLinkProps['href']>): string {
    return typeof url === 'string' ? url : url.url;
}

/** As '4,2 MB', and never as nothing when there is something. */
export const megabytes = (bytes: number) =>
    `${(bytes === 0 ? 0 : Math.max(0.1, bytes / 1024 / 1024)).toLocaleString(
        region,
        { maximumFractionDigits: 1 },
    )} MB`;
