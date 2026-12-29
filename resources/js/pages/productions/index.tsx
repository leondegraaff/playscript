import { Head, Link, usePage } from '@inertiajs/react';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { show as application } from '@/routes/applications';
import { show as showInventory } from '@/routes/inventories';
import { create, show } from '@/routes/productions';

export default function Productions({
    applications,
    inventories,
}: {
    /** Asked for, and not in yet. */
    applications: { id: number; name: string; title: string | null }[];
    /** That this user manages. */
    inventories: { id: number; name: string }[];
}) {
    const { auth, productions } = usePage().props;

    return (
        <>
            <Head title={t('productions.title')} />
            <PageHeader title={t('productions.title')}>
                {auth.user?.can_create_productions && (
                    <Button asChild>
                        <Link href={create()}>{t('productions.new')}</Link>
                    </Button>
                )}
            </PageHeader>

            {productions.length + applications.length + inventories.length ===
            0 ? (
                <p className="text-muted">{t('productions.empty')}</p>
            ) : (
                <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {productions.map(({ slug, name, title }) => (
                        <li key={slug}>
                            <Link
                                href={show(slug)}
                                className="flex h-full min-h-20 flex-col justify-center rounded-lg border bg-surface p-5 hover:bg-ground"
                            >
                                <span className="text-lg font-bold">
                                    {name}
                                </span>
                                {title && (
                                    <span className="text-muted">{title}</span>
                                )}
                            </Link>
                        </li>
                    ))}
                    {applications.map(({ id, name, title }) => (
                        <li key={id}>
                            <Link
                                href={application(id)}
                                className="flex h-full min-h-20 flex-col justify-center rounded-lg border border-dashed p-5 hover:bg-surface"
                            >
                                <span className="text-lg font-bold">
                                    {name}
                                </span>
                                {title && (
                                    <span className="text-muted">{title}</span>
                                )}
                                <span className="text-small text-muted">
                                    {t('join.waiting')}
                                </span>
                            </Link>
                        </li>
                    ))}
                    {inventories.map(({ id, name }) => (
                        <li key={id}>
                            <Link
                                href={showInventory(id)}
                                className="flex h-full min-h-20 flex-col justify-center rounded-lg border bg-surface p-5 hover:bg-ground"
                            >
                                <span className="text-lg font-bold">
                                    {name}
                                </span>
                                <span className="text-muted">
                                    {t('inventory.title')}
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </>
    );
}
