import { Head, Link, usePage } from '@inertiajs/react';
import LookStatus from '@/components/look-status';
import PageHeader from '@/components/page-header';
import QuickChange from '@/components/quick-change';
import { t } from '@/lib/i18n';
import { show } from '@/routes/productions/looks';
import type { CostumeChange, Look } from '@/types';

/** What a player wears, in the order of the evening. */
export default function MyLooks({
    looks,
    changes,
}: {
    looks: Look[];
    /** Those that have to be quick. */
    changes: CostumeChange[];
}) {
    const production = usePage().props.currentProduction;

    return production ? (
        <>
            <Head title={t('looks.mine')} />
            <PageHeader
                title={t('looks.mine')}
                subtitle={production.member.display_name}
            />
            {looks.length === 0 && (
                <p className="text-muted">{t('looks.none')}</p>
            )}
            {changes.length > 0 && (
                <div className="grid gap-3 lg:grid-cols-2">
                    {changes.map((change) => (
                        <QuickChange key={change.key} change={change} />
                    ))}
                </div>
            )}
            <ul className="grid gap-3 lg:grid-cols-2">
                {looks.map((look) => (
                    <li key={look.id} className="flex">
                        <Link
                            href={show({
                                production: production.slug,
                                look: look.id,
                            })}
                            className="flex w-full gap-4 rounded-lg border bg-surface p-4 hover:bg-soft"
                        >
                            {look.photos[0] && (
                                <img
                                    src={look.photos[0].url}
                                    alt=""
                                    loading="lazy"
                                    className="aspect-3/4 w-20 shrink-0 self-start rounded-md border object-cover"
                                />
                            )}
                            <div className="flex min-w-0 flex-1 flex-col gap-1">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <h2 className="font-semibold break-words">
                                        {look.name}
                                    </h2>
                                    {look.items.length > 0 && (
                                        <LookStatus items={look.items} />
                                    )}
                                </div>
                                <p className="text-small text-muted">
                                    {look.scenes || t('looks.not_on_stage')}
                                </p>
                                {look.description && (
                                    <p className="line-clamp-3 break-words">
                                        {look.description}
                                    </p>
                                )}
                            </div>
                        </Link>
                    </li>
                ))}
            </ul>
        </>
    ) : null;
}
