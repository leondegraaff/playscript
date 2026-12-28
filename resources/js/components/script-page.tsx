import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import ClosedNotice from '@/components/closed-notice';
import PageHeader from '@/components/page-header';
import TabNav from '@/components/tab-nav';
import { t } from '@/lib/i18n';
import { script } from '@/routes/productions';
import { index as ideas } from '@/routes/productions/ideas';
import { index as plan } from '@/routes/productions/plan';

/** The title and, for whoever writes, the tabs of the script. */
export default function ScriptPage({
    title = t('script.title'),
    subtitle,
    actions,
    children,
}: {
    title?: string;
    /** After the title of the play. */
    subtitle?: string;
    actions?: ReactNode;
    children: ReactNode;
}) {
    const production = usePage().props.currentProduction;

    if (!production) {
        return null;
    }

    const { slug, can } = production;

    return (
        <>
            <Head title={title} />
            <PageHeader
                title={t('script.title')}
                subtitle={[production.title ?? production.name, subtitle]
                    .filter(Boolean)
                    .join(' · ')}
            >
                {actions && (
                    <div className="flex flex-wrap gap-2">{actions}</div>
                )}
            </PageHeader>
            {can.edit_script && (
                <TabNav
                    label={t('script.title')}
                    tabs={[
                        { label: t('ideas.title'), href: ideas(slug) },
                        { label: t('scene_plan.title'), href: plan(slug) },
                        {
                            label: t('script.title'),
                            href: script(slug),
                            isExact: true,
                        },
                    ]}
                />
            )}
            {can.edit_script && <ClosedNotice />}
            {children}
        </>
    );
}
