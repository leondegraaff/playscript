import { Head, Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import PageHeader from '@/components/page-header';
import { useIsCurrentUrl } from '@/hooks/use-current-url';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { index, music, practice } from '@/routes/productions/audio';

/** The title and the tabs that the audio pages share. */
export default function AudioPage({
    title,
    subtitle,
    actions,
    children,
}: {
    title: string;
    subtitle: string | null;
    actions?: ReactNode;
    children: ReactNode;
}) {
    const production = usePage().props.currentProduction;
    const isCurrent = useIsCurrentUrl();

    if (!production) {
        return null;
    }

    const { slug, can } = production;
    // The band only has the music.
    const tabs = [
        ...(can.review_recordings
            ? [
                  { label: t('audio.recordings'), href: index(slug) },
                  { label: t('audio.practice'), href: practice(slug) },
              ]
            : []),
        { label: t('audio.music'), href: music(slug) },
    ];

    return (
        <>
            <Head title={title} />
            <PageHeader
                title={t('audio.title')}
                subtitle={[production.name, subtitle]
                    .filter(Boolean)
                    .join(' · ')}
            >
                {actions}
            </PageHeader>
            <nav
                aria-label={t('audio.title')}
                className="flex overflow-x-auto border-b"
            >
                {tabs.map(({ label, href }) => (
                    <Link
                        key={label}
                        href={href}
                        aria-current={isCurrent(href) ? 'page' : undefined}
                        className={cn(
                            'flex min-h-11 shrink-0 items-center border-b-3 px-3 -outline-offset-2 md:px-4',
                            isCurrent(href)
                                ? 'border-slate font-semibold'
                                : 'border-transparent text-muted hover:text-ink',
                        )}
                    >
                        {label}
                    </Link>
                ))}
            </nav>
            {children}
        </>
    );
}
