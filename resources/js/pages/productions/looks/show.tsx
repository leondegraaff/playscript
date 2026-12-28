import { Head, router, usePage } from '@inertiajs/react';
import { LookPhotos, LookText } from '@/components/look-card';
import PageHeader from '@/components/page-header';
import { PhotoButton } from '@/components/photo';
import QuickChange from '@/components/quick-change';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import WorkStatus from '@/components/work-status';
import { t } from '@/lib/i18n';
import { dayLabel } from '@/lib/planning';
import { euro, workTypes } from '@/lib/work';
import { mine } from '@/routes/productions/looks';
import { store } from '@/routes/productions/looks/photos';
import { update } from '@/routes/productions/work';
import type { CostumeChange, Look, LookItem } from '@/types';

/** One look as its player sees it. */
export default function LookPage({
    look,
    changes,
    index,
    total,
}: {
    look: Look;
    /** To this look, those that have to be quick. */
    changes: CostumeChange[];
    index: number | false;
    total: number;
}) {
    const production = usePage().props.currentProduction;

    if (!production) {
        return null;
    }

    const place = { production: production.slug, look: look.id };

    return (
        <>
            <Head title={look.name} />
            <PageHeader
                title={look.name}
                subtitle={[
                    look.player,
                    index !== false &&
                        t('looks.place', { index: index + 1, total }),
                ]
                    .filter(Boolean)
                    .join(' · ')}
            >
                {index !== false && total > 1 && (
                    <TextLink
                        href={mine(production.slug)}
                        className="inline-flex min-h-11 items-center"
                    >
                        {t('looks.all')}
                    </TextLink>
                )}
            </PageHeader>
            <div className="grid items-start gap-4 lg:grid-cols-2">
                <section className="flex flex-col gap-3 rounded-lg border bg-surface p-4">
                    {look.photos.length > 0 && (
                        <LookPhotos look={look} place={place} />
                    )}
                    <LookText look={look} />
                    <p className="text-small text-muted">
                        {look.scenes || t('looks.not_on_stage')}
                    </p>
                    {look.can_add_photo && (
                        <div>
                            <PhotoButton url={store.url(place)} />
                        </div>
                    )}
                </section>
                <section className="rounded-lg border bg-surface p-4">
                    <h2 className="text-caption font-semibold tracking-wide text-muted uppercase">
                        {t('looks.items')}
                    </h2>
                    {look.items.length === 0 ? (
                        <p className="mt-2 text-muted">{t('looks.no_items')}</p>
                    ) : (
                        <ul className="mt-2 divide-y-1 divide-soft border-t-1 border-soft">
                            {look.items.map((item) => (
                                <Item
                                    key={item.id}
                                    production={production.slug}
                                    item={item}
                                />
                            ))}
                        </ul>
                    )}
                </section>
                {changes.map((change) => (
                    <QuickChange key={change.key} change={change} />
                ))}
            </div>
        </>
    );
}

function Item({ production, item }: { production: string; item: LookItem }) {
    const hasButton = item.is_mine && item.group !== 'done';
    const about = [
        item.is_mine
            ? item.acquire && t(`acquire.${item.acquire}`)
            : item.owner && t('looks.arranged_by', { name: item.owner }),
        item.due_date && item.group !== 'done' && dayLabel(item.due_date),
        item.cost_cents ? euro(item.cost_cents) : null,
    ].filter(Boolean);

    return (
        <li className="flex min-h-14 flex-wrap items-center gap-3 py-2">
            <div className="min-w-0 flex-1">
                <p className="font-semibold break-words">{item.name}</p>
                {about.length > 0 && (
                    <p className="text-small text-muted">{about.join(' · ')}</p>
                )}
                {item.note && (
                    <p className="text-small break-words whitespace-pre-wrap text-muted">
                        {item.note}
                    </p>
                )}
            </div>
            {(!hasButton || item.is_late) && (
                <WorkStatus kind="item" work={item} />
            )}
            {hasButton && (
                <Button
                    variant="outline"
                    aria-label={`${t('looks.have_it')}: ${item.name}`}
                    onClick={() =>
                        router.put(
                            update({
                                production,
                                type: workTypes.item,
                                id: item.id,
                            }),
                            { status: 'ready' },
                            { preserveScroll: true, preserveState: true },
                        )
                    }
                >
                    {t('looks.have_it')}
                </Button>
            )}
        </li>
    );
}
