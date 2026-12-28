import { Head, Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import PageHeader from '@/components/page-header';
import { useIsCurrentUrl } from '@/hooks/use-current-url';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import {
    availability,
    cancellations,
    myAvailability,
    schedule,
    timeline,
} from '@/routes/productions/planning';

/** The title and the tabs that the planning pages share. */
export default function PlanningPage({
    title,
    subtitle,
    actions,
    children,
}: {
    title: string;
    /** After the name of the production. */
    subtitle?: string;
    /** Buttons beside the title. */
    actions?: ReactNode;
    children: ReactNode;
}) {
    const production = usePage().props.currentProduction;
    const isCurrent = useIsCurrentUrl();

    if (!production) {
        return null;
    }

    const { slug, can } = production;
    const tabs: {
        label: string;
        href: ReturnType<typeof schedule>;
        isWide?: boolean;
        /** What still asks for attention there. */
        count?: number;
    }[] = can.oversee_planning
        ? [
              { label: t('planning.schedule'), href: schedule(slug) },
              {
                  label: t('planning.timeline'),
                  href: timeline(slug),
                  isWide: true,
              },
              { label: t('planning.availability'), href: availability(slug) },
              {
                  label: t('planning.cancellations'),
                  href: cancellations(slug),
                  count: production.open_cancellations,
              },
          ]
        : [
              { label: t('planning.schedule'), href: schedule(slug) },
              { label: t('planning.availability'), href: myAvailability(slug) },
          ];

    return (
        <>
            <Head title={title} />
            <PageHeader
                title={t('planning.title')}
                subtitle={[production.name, subtitle]
                    .filter(Boolean)
                    .join(' · ')}
            >
                {actions && (
                    <div className="flex flex-wrap gap-2">{actions}</div>
                )}
            </PageHeader>

            <nav
                aria-label={t('planning.title')}
                className="flex overflow-x-auto border-b"
            >
                {tabs.map(({ label, href, isWide, count }) => (
                    <Link
                        key={label}
                        href={href}
                        aria-current={isCurrent(href) ? 'page' : undefined}
                        className={cn(
                            'min-h-11 shrink-0 items-center border-b-3 px-3 -outline-offset-2 md:px-4',
                            isWide ? 'hidden md:flex' : 'flex',
                            isCurrent(href)
                                ? 'border-slate font-semibold'
                                : 'border-transparent text-muted hover:text-ink',
                        )}
                    >
                        {label}
                        {count ? (
                            <span className="ml-2 rounded-sm bg-negative-bg px-2 text-caption font-semibold text-negative-fg">
                                {count}
                            </span>
                        ) : null}
                    </Link>
                ))}
            </nav>

            {children}
        </>
    );
}
