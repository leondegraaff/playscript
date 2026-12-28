import { router, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import DisplayLink from '@/components/display/link';
import FormDialog from '@/components/form-dialog';
import type { PlanAction } from '@/components/plan-card';
import PlanCard from '@/components/plan-card';
import PlanFields from '@/components/plan-fields';
import PlanTable from '@/components/plan-table';
import ScriptPage from '@/components/script-page';
import { Button } from '@/components/ui/button';
import { useReorder } from '@/hooks/use-reorder';
import { t } from '@/lib/i18n';
import { hours, orderAfterMove, planCards } from '@/lib/scene-plan';
import { cn } from '@/lib/utils';
import { planVisit } from '@/lib/visits';
import {
    destroy,
    order,
    park,
    start,
    store,
    update,
} from '@/routes/productions/plan';
import type { PlanCharacter, PlanRow } from '@/types';

type View = 'cards' | 'characters';

export default function ScenePlan({
    rows,
    duration,
    characters,
}: {
    rows: PlanRow[];
    /** Of the evening with its music, and the scenes that are not in it. */
    duration: { seconds: number; unknown: number };
    characters: PlanCharacter[];
}) {
    const production = usePage().props.currentProduction;
    const cards = useMemo(() => planCards(rows), [rows]);
    const [view, setView] = useState<View>('cards');
    const [action, setAction] = useState<PlanAction | null>(null);
    const move = (from: number, to: number) =>
        router.put(
            order(production!.slug),
            { items: orderAfterMove(cards, from, to) },
            planVisit,
        );
    const reorder = useReorder(move);

    if (!production) {
        return null;
    }

    const { slug, closed_on: closed } = production;
    const canChange = !closed;
    const scenes = cards.flatMap(({ scene }) => scene ?? []);
    const planned = scenes.filter(({ status }) => status === 'planned').length;
    // Music before the first scene stays where it is.
    const first = cards[0]?.scene ? 0 : 1;
    const close = () => setAction(null);

    return (
        <ScriptPage
            title={t('scene_plan.title')}
            subtitle={
                scenes.length > 0
                    ? [
                          scenes.length === 1
                              ? t('dashboard.scenes_one')
                              : t('dashboard.scenes_many', {
                                    count: scenes.length,
                                }),
                          ...(planned > 0
                              ? [t('scene_plan.planned', { count: planned })]
                              : []),
                      ].join(', ')
                    : undefined
            }
            actions={
                <>
                    <DisplayLink production={slug} />
                    {canChange && (
                        <FormDialog
                            title={t('order.add_scene')}
                            submitLabel={t('common.add')}
                            trigger={<Button>{t('order.add_scene')}</Button>}
                            form={store.form(slug)}
                            fields={(errors) => (
                                <PlanFields
                                    characters={characters}
                                    errors={errors}
                                />
                            )}
                        />
                    )}
                </>
            }
        >
            {cards.length === 0 ? (
                <p className="text-muted">{t('script.empty')}</p>
            ) : (
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div
                        role="group"
                        aria-label={t('scene_plan.view')}
                        className="flex overflow-hidden rounded-md border bg-surface"
                    >
                        {(['cards', 'characters'] as const).map((each) => (
                            <button
                                key={each}
                                type="button"
                                aria-pressed={view === each}
                                onClick={() => setView(each)}
                                className={cn(
                                    'min-h-11 px-4 -outline-offset-4',
                                    view === each
                                        ? 'bg-slate font-semibold text-on-slate'
                                        : 'hover:bg-soft',
                                )}
                            >
                                {t(
                                    each === 'cards'
                                        ? 'scene_plan.cards'
                                        : 'characters.title',
                                )}
                            </button>
                        ))}
                    </div>
                    <p>
                        {t('scene_plan.duration')}{' '}
                        <strong className="font-semibold">
                            {hours(duration.seconds)}
                        </strong>
                        {duration.unknown > 0 && (
                            <span className="text-muted">
                                {` · ${
                                    duration.unknown === 1
                                        ? t('scene_plan.unknown_one')
                                        : t('scene_plan.unknown_many', {
                                              count: duration.unknown,
                                          })
                                }`}
                            </span>
                        )}
                    </p>
                </div>
            )}
            {view === 'characters' && scenes.length > 0 ? (
                <PlanTable scenes={scenes} characters={characters} />
            ) : (
                <ol className="grid items-start gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {cards.map((card, index) => (
                        <li
                            key={card.scene?.id ?? 'start'}
                            {...(card.scene ? reorder.handlers(index) : {})}
                            className={cn(
                                'flex min-w-0 flex-col gap-2 rounded-md',
                                reorder.isDragged(index) && 'opacity-50',
                                reorder.isTarget(index) &&
                                    'outline-2 outline-offset-2 outline-green-bright',
                            )}
                        >
                            <PlanCard
                                production={slug}
                                card={card}
                                characters={characters}
                                canChange={canChange}
                                isFirst={index <= first}
                                isLast={index === cards.length - 1}
                                onMove={(by) => move(index, index + by)}
                                onAction={setAction}
                            />
                        </li>
                    ))}
                </ol>
            )}

            {action?.kind === 'edit' && (
                <FormDialog
                    open
                    onOpenChange={close}
                    title={t('order.edit_scene')}
                    form={update.form({
                        production: slug,
                        planScene: action.scene.id,
                    })}
                    fields={(errors) => (
                        <PlanFields
                            scene={action.scene}
                            characters={characters}
                            errors={errors}
                        />
                    )}
                />
            )}
            <ConfirmDialog
                open={action?.kind === 'start'}
                onOpenChange={close}
                title={t('scene_plan.start')}
                description={t('scene_plan.start_confirm', {
                    title: action?.scene.title ?? '',
                })}
                confirmLabel={t('scene_plan.start')}
                confirmVariant="default"
                onConfirm={() =>
                    action &&
                    router.post(
                        start({
                            production: slug,
                            planScene: action.scene.id,
                        }),
                    )
                }
            />
            <ConfirmDialog
                open={action?.kind === 'park'}
                onOpenChange={close}
                title={t('scene_plan.park')}
                description={t('scene_plan.park_confirm', {
                    title: action?.scene.title ?? '',
                })}
                confirmLabel={t('scene_plan.park')}
                confirmVariant="default"
                onConfirm={() =>
                    action &&
                    router.post(
                        park({
                            production: slug,
                            planScene: action.scene.id,
                        }),
                        {},
                        planVisit,
                    )
                }
            />
            <ConfirmDialog
                open={action?.kind === 'remove'}
                onOpenChange={close}
                title={t('order.remove_title', {
                    title: action?.scene.title ?? '',
                })}
                description={t('common.irreversible')}
                onConfirm={() =>
                    action &&
                    router.delete(
                        destroy({
                            production: slug,
                            planScene: action.scene.id,
                        }),
                        planVisit,
                    )
                }
            />
        </ScriptPage>
    );
}
