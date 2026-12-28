import { Head, Link, router, usePage } from '@inertiajs/react';
import ClosedNotice from '@/components/closed-notice';
import ConfirmDialog from '@/components/confirm-dialog';
import PageHeader from '@/components/page-header';
import Pill from '@/components/pill';
import ProgressBar from '@/components/progress-bar';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { linesLabel, totalOf } from '@/lib/recording';
import { destroyAll, scene as showScene } from '@/routes/productions/recording';
import type { RecordingGroup, SceneRef } from '@/types';

type Counts = Record<RecordingGroup, number>;

type Row = SceneRef & { counts: Counts; notes: string[] };

const details = (counts: Counts) =>
    [
        linesLabel(totalOf(counts)),
        counts.rejected > 0 &&
            t('recording.rejected', { count: counts.rejected }),
        counts.again > 0 && t('recording.expired', { count: counts.again }),
        counts.todo > 0 && t('recording.not_yet', { count: counts.todo }),
    ]
        .filter(Boolean)
        .join(' · ');

function StatePill({ counts }: { counts: Counts }) {
    const again = counts.again + counts.rejected;

    return again > 0 ? (
        <Pill tone={counts.rejected > 0 ? 'negative' : 'outline'}>
            {t('recording.again', { count: again })}
        </Pill>
    ) : counts.todo > 0 ? (
        <Pill tone="outline">
            {t('recording.todo', { count: counts.todo })}
        </Pill>
    ) : (
        <Pill tone="positive">{t('recording.done')}</Pill>
    );
}

/** Without an address there is nothing to record any more. */
function SceneRow({ scene, href }: { scene: Row; href: string | null }) {
    const className =
        'flex min-h-16 items-center gap-3 rounded-lg border bg-surface px-4 py-3';
    const content = (
        <>
            <span className="min-w-0 flex-1">
                <span className="block font-semibold break-words">
                    {`${t('common.scene', { number: scene.number })} · ${scene.title}`}
                </span>
                <span className="block text-small text-muted">
                    {details(scene.counts)}
                </span>
            </span>
            <StatePill counts={scene.counts} />
        </>
    );

    return href === null ? (
        <div className={className}>{content}</div>
    ) : (
        <Link href={href} className={cn(className, 'hover:bg-soft')}>
            {content}
        </Link>
    );
}

export default function RecordingOverview({
    roles,
    counts,
    minutes,
    hasRecordings,
    scenes,
}: {
    roles: string[];
    counts: Counts;
    minutes: number;
    hasRecordings: boolean;
    scenes: Row[];
}) {
    const production = usePage().props.currentProduction;

    if (!production) {
        return null;
    }

    const { slug, member, closed_on: closed } = production;
    const total = totalOf(counts);
    const next = scenes.find((each) => each.counts.done < totalOf(each.counts));

    return (
        <>
            <Head title={t('recording.title')} />
            <div className="mx-auto flex w-full max-w-xl flex-col gap-4">
                <PageHeader
                    title={t('recording.title')}
                    subtitle={[member.display_name, ...roles].join(' · ')}
                />

                <ClosedNotice />

                {total === 0 ? (
                    <p className="text-muted">{t('recording.none')}</p>
                ) : (
                    <section className="flex flex-col gap-3 rounded-lg border bg-surface p-4">
                        <div className="flex flex-wrap items-baseline justify-between gap-x-4">
                            <h2 className="text-body font-bold">
                                {t('recording.progress', {
                                    count: counts.done,
                                    total,
                                })}
                            </h2>
                            {minutes > 0 && (
                                <p className="text-muted">
                                    {minutes === 1
                                        ? t('recording.minutes_one')
                                        : t('recording.minutes_many', {
                                              count: minutes,
                                          })}
                                </p>
                            )}
                        </div>
                        <div className="flex">
                            <ProgressBar value={counts.done} total={total} />
                        </div>
                    </section>
                )}

                {scenes.flatMap(({ id, number, notes }) =>
                    notes.map((note) => (
                        <section
                            key={`${id} ${note}`}
                            className="rounded-lg bg-negative-bg px-4 py-3 text-negative-fg"
                        >
                            <h2 className="text-small font-bold">
                                {t('recording.note_scene', { number })}
                            </h2>
                            <p className="break-words">{note}</p>
                        </section>
                    )),
                )}

                <ul className="grid gap-2.5">
                    {scenes.map((scene) => (
                        <li key={scene.id}>
                            <SceneRow
                                scene={scene}
                                href={
                                    closed
                                        ? null
                                        : showScene.url({
                                              production: slug,
                                              scene: scene.id,
                                          })
                                }
                            />
                        </li>
                    ))}
                </ul>

                {next && !closed && (
                    <Button asChild className="min-h-13">
                        <Link
                            href={showScene({
                                production: slug,
                                scene: next.id,
                            })}
                        >
                            {counts.done === 0
                                ? t('recording.begin')
                                : t('recording.continue')}
                        </Link>
                    </Button>
                )}

                {hasRecordings && (
                    <ConfirmDialog
                        title={t('recording.remove_all')}
                        description={t('common.irreversible')}
                        onConfirm={() =>
                            router.delete(destroyAll(slug), {
                                preserveScroll: true,
                            })
                        }
                    >
                        <Button
                            variant="ghost"
                            className="self-center underline"
                        >
                            {t('recording.remove_all')}
                        </Button>
                    </ConfirmDialog>
                )}
            </div>
        </>
    );
}
