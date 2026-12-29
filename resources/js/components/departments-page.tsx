import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import PageHeader from '@/components/page-header';
import type { Tab } from '@/components/tab-nav';
import TabNav from '@/components/tab-nav';
import { t } from '@/lib/i18n';
import { index as cleanup } from '@/routes/productions/cleanup';
import { index as changes } from '@/routes/productions/costume-changes';
import { index as tech } from '@/routes/productions/cues';
import { index as overview } from '@/routes/productions/departments';
import { index as looks } from '@/routes/productions/looks';
import { index as makeup } from '@/routes/productions/makeup';
import { index as props } from '@/routes/productions/props';
import { index as set } from '@/routes/productions/set';
import { index as tasks } from '@/routes/productions/tasks';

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
        ...(can.plan
            ? [{ label: t('cleanup.title'), href: cleanup(slug) }]
            : []),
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
            <TabNav label={t('departments.title')} tabs={tabs} />
            {children}
        </>
    );
}
