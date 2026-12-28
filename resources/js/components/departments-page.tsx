import type { InertiaLinkProps } from '@inertiajs/react';
import { Head, Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import PageHeader from '@/components/page-header';
import Pill from '@/components/pill';
import { useIsCurrentUrl } from '@/hooks/use-current-url';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { index as changes } from '@/routes/productions/costume-changes';
import { index as tech } from '@/routes/productions/cues';
import { index as overview } from '@/routes/productions/departments';
import { index as looks } from '@/routes/productions/looks';
import { index as makeup } from '@/routes/productions/makeup';
import { index as props } from '@/routes/productions/props';
import { index as set } from '@/routes/productions/set';
import { index as tasks } from '@/routes/productions/tasks';

type Tab = {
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

/** The title and the tabs that the departments share. */
export default function DepartmentsPage({
    title,
    subtitle = [],
    actions,
    children,
}: {
    title: string;
    /** After the name of the production. */
    subtitle?: (string | false)[];
    actions?: ReactNode;
    children: ReactNode;
}) {
    const { currentProduction: production, tightChanges } = usePage().props;
    const isCurrent = useIsCurrentUrl();

    if (!production) {
        return null;
    }

    const { slug, can } = production;
    const tabs: Tab[] = [
        {
            label: t('departments.overview'),
            href: overview(slug),
            isExact: true,
        },
        ...(can.see_looks
            ? [
                  { label: t('looks.title'), href: looks(slug) },
                  {
                      label: t('changes.title'),
                      href: changes(slug),
                      count: tightChanges,
                  },
              ]
            : []),
        { label: t('makeup.title'), href: makeup(slug) },
        { label: t('props.title'), href: props(slug) },
        { label: t('set.title'), href: set(slug) },
        { label: t('cues.title'), href: tech(slug) },
        { label: t('tasks.title'), href: tasks(slug) },
    ];

    return (
        <>
            <Head title={title} />
            <PageHeader
                title={t('departments.title')}
                subtitle={[production.name, ...subtitle]
                    .filter(Boolean)
                    .join(' · ')}
            >
                {actions && (
                    <div className="flex flex-wrap gap-2">{actions}</div>
                )}
            </PageHeader>
            <nav
                aria-label={t('departments.title')}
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
            {children}
        </>
    );
}
