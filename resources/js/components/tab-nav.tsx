import type { InertiaLinkProps } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import Pill from '@/components/pill';
import { useIsCurrentUrl } from '@/hooks/use-current-url';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

export type Tab = {
    label: string;
    href: NonNullable<InertiaLinkProps['href']>;
    /** What needs attention there. */
    count?: number | null;
    /** The others are below it. */
    isExact?: boolean;
};

/** On a phone the row is wider than the screen. */
const showCurrent = (tab: HTMLAnchorElement | null) => {
    if (tab?.ariaCurrent) {
        tab.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    }
};

export default function TabNav({
    label,
    tabs,
}: {
    label: string;
    tabs: Tab[];
}) {
    const isCurrent = useIsCurrentUrl();

    return (
        <nav
            aria-label={label}
            className="flex [scrollbar-width:none] overflow-x-auto border-b"
        >
            {tabs.map(({ label, href, count, isExact }) => (
                <Link
                    key={label}
                    href={href}
                    ref={showCurrent}
                    aria-current={
                        isCurrent(href, !isExact) ? 'page' : undefined
                    }
                    className={cn(
                        'flex min-h-11 shrink-0 items-center border-b-3 px-3 -outline-offset-2 md:px-4',
                        isCurrent(href, !isExact)
                            ? 'border-slate font-semibold'
                            : 'border-transparent text-muted hover:text-ink',
                    )}
                >
                    {label}
                    {count ? (
                        <span className="ml-2">
                            <Pill tone="negative">
                                {count}
                                <span className="sr-only">
                                    {' '}
                                    {t('changes.tight')}
                                </span>
                            </Pill>
                        </span>
                    ) : null}
                </Link>
            ))}
        </nav>
    );
}
