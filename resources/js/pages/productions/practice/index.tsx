import { Head, Link, usePage } from '@inertiajs/react';
import { Eye } from 'lucide-react';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { formatRecentDay } from '@/lib/dates';
import { t } from '@/lib/i18n';
import { offline, scene as showScene } from '@/routes/productions/practice';
import { queuedCounts } from '@/lib/offline-queue';
import type { SceneRef } from '@/types';

type Row = SceneRef & { count: number; last_on: string | null };

const times = (count: number) => t('practice.times', { count });

function Fact({ label, value }: { label: string; value: string }) {
    return (
        <div className="flex-1">
            <dt className="text-caption text-muted">{label}</dt>
            <dd className="text-lg font-bold">{value}</dd>
        </div>
    );
}

export default function PracticeOverview({
    revision,
    scenes: known,
}: {
    /** The counts are since this one. */
    revision: number | null;
    scenes: Row[];
}) {
    const { currentProduction: production, auth } = usePage().props;

    if (!production) {
        return null;
    }

    // What was practised without a connection and still has to be sent.
    const queue = auth.user ? queuedCounts(auth.user.id, production.slug) : [];
    const scenes = known.map((row) => {
        const more = queue.find(
            (count) => count.scene === row.id && count.revision === revision,
        );

        return more
            ? { ...row, count: row.count + more.times, last_on: more.on }
            : row;
    });
    const done = scenes.filter(({ count }) => count > 0);

    return (
        <>
            <Head title={t('practice.title')} />
            <div className="mx-auto flex w-full max-w-xl flex-col gap-4">
                <PageHeader title={t('practice.title')}>
                    <Button asChild variant="outline">
                        <Link href={offline(production.slug)}>
                            {t('offline.title')}
                        </Link>
                    </Button>
                </PageHeader>
                <h2 className="font-serif text-lg font-semibold">
                    {t('practice.progress')}
                </h2>
                <dl className="flex gap-3 rounded-lg border bg-surface p-4">
                    <Fact
                        label={t('practice.practised')}
                        value={times(
                            scenes.reduce((sum, { count }) => sum + count, 0),
                        )}
                    />
                    <Fact
                        label={t('practice.scenes')}
                        value={t('practice.scenes_of', {
                            count: done.length,
                            total: scenes.length,
                        })}
                    />
                    {revision !== null && (
                        <Fact
                            label={t('practice.since')}
                            value={t('revision.number', { number: revision })}
                        />
                    )}
                </dl>
                {scenes.length === 0 ? (
                    <p className="text-muted">{t('practice.none')}</p>
                ) : (
                    <ul className="grid gap-2.5">
                        {scenes.map(({ id, number, title, count, last_on }) => (
                            <li key={id}>
                                <Link
                                    href={showScene({
                                        production: production.slug,
                                        scene: id,
                                    })}
                                    className="flex min-h-16 items-center gap-3 rounded-lg border bg-surface px-4 py-3 hover:bg-soft"
                                >
                                    <span className="min-w-0 flex-1">
                                        <span className="block font-semibold break-words">
                                            {`${t('common.scene', { number })} · ${title}`}
                                        </span>
                                        {last_on && (
                                            <span className="block text-small text-muted">
                                                {t('practice.last_on', {
                                                    day: formatRecentDay(
                                                        last_on,
                                                    ),
                                                })}
                                            </span>
                                        )}
                                    </span>
                                    {count > 0 ? (
                                        <strong className="font-semibold whitespace-nowrap">
                                            {times(count)}
                                        </strong>
                                    ) : (
                                        <span className="whitespace-nowrap text-muted">
                                            {t('practice.not_yet')}
                                        </span>
                                    )}
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
                <p className="flex items-center gap-2.5 rounded-lg bg-tint px-4 py-3 text-small text-green-text">
                    <Eye className="size-4.5 shrink-0" aria-hidden="true" />
                    {t('practice.director_sees')}
                </p>
            </div>
        </>
    );
}
