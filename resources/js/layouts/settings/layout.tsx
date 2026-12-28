import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import PageHeader from '@/components/page-header';
import { useIsCurrentUrl } from '@/hooks/use-current-url';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { edit as appearance } from '@/routes/appearance';
import { edit as notifications } from '@/routes/notifications';
import { edit as profile } from '@/routes/profile';
import { edit as security } from '@/routes/security';

const items = [
    { label: t('settings.profile'), href: profile() },
    { label: t('settings.security'), href: security() },
    { label: t('notifications.title'), href: notifications() },
    { label: t('settings.appearance'), href: appearance() },
];

export default function SettingsLayout({ children }: { children: ReactNode }) {
    const isCurrent = useIsCurrentUrl();

    return (
        <>
            <PageHeader title={t('settings.title')} />
            <nav
                aria-label={t('settings.title')}
                className="flex flex-wrap gap-2"
            >
                {items.map(({ label, href }) => (
                    <Link
                        key={label}
                        href={href}
                        aria-current={isCurrent(href) ? 'page' : undefined}
                        className={cn(
                            'flex min-h-11 items-center rounded-pill border px-4',
                            isCurrent(href)
                                ? 'border-slate bg-slate font-semibold text-on-slate'
                                : 'bg-surface hover:bg-soft',
                        )}
                    >
                        {label}
                    </Link>
                ))}
            </nav>
            <div className="flex max-w-xl flex-col gap-4">{children}</div>
        </>
    );
}
