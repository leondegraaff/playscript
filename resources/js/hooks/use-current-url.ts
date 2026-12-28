import type { InertiaLinkProps } from '@inertiajs/react';
import { usePage } from '@inertiajs/react';
import { toUrl } from '@/lib/utils';

export function useIsCurrentUrl(): (
    href: NonNullable<InertiaLinkProps['href']>,
    withPagesBelow?: boolean,
) => boolean {
    const path = usePage().url.split(/[?#]/)[0];

    return (href, withPagesBelow = false) =>
        toUrl(href) === path ||
        (withPagesBelow && path.startsWith(`${toUrl(href)}/`));
}
