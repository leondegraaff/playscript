import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import PageHeader from '@/components/page-header';
import TabNav from '@/components/tab-nav';
import { t } from '@/lib/i18n';
import { edit, show } from '@/routes/inventories';
import { index as places } from '@/routes/inventories/places';
import { transport } from '@/routes/productions/inventory';
import type { InventoryHead } from '@/types';

/** The title and the tabs that the pages of the inventory share. */
export default function InventoryPage({
    inventory: { id, name, is_manager, here },
    title,
    actions,
    children,
}: {
    inventory: InventoryHead;
    title: string;
    actions?: ReactNode;
    children: ReactNode;
}) {
    return (
        <>
            <Head title={title} />
            <PageHeader title={t('inventory.title')} subtitle={name}>
                {actions && (
                    <div className="flex flex-wrap gap-2">{actions}</div>
                )}
            </PageHeader>
            <TabNav
                label={t('inventory.title')}
                tabs={[
                    {
                        label: t('inventory.items'),
                        href: show(id),
                        isExact: true,
                    },
                    { label: t('inventory.places'), href: places(id) },
                    ...(here
                        ? [
                              {
                                  label: t('inventory.transport'),
                                  href: transport(here.slug),
                              },
                          ]
                        : []),
                    ...(is_manager
                        ? [{ label: t('inventory.manage'), href: edit(id) }]
                        : []),
                ]}
            />
            {children}
        </>
    );
}
