import { Link, router, usePage } from '@inertiajs/react';
import { ArrowDown, ArrowUp } from 'lucide-react';
import { useState } from 'react';
import DepartmentsPage from '@/components/departments-page';
import Field from '@/components/field';
import FormDialog from '@/components/form-dialog';
import FromInventory, { BorrowedPhoto } from '@/components/from-inventory';
import Photo from '@/components/photo';
import Pill from '@/components/pill';
import SetScenePanel, { knownStates } from '@/components/set-scene';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import WorkDetail, { Fact, Facts } from '@/components/work-detail';
import WorkFields from '@/components/work-fields';
import WorkStatus from '@/components/work-status';
import WorkTable from '@/components/work-table';
import { useOpened } from '@/hooks/use-opened';
import { duration } from '@/lib/duration';
import { t } from '@/lib/i18n';
import { costOf, countOf, euro } from '@/lib/work';
import { create as planEvent } from '@/routes/productions/planning/events';
import { show as print } from '@/routes/productions/print';
import * as elementRoutes from '@/routes/productions/set-elements';
import type { Changeover, SetElement, SetScene, WorkOwner } from '@/types';

export default function SetPage({
    elements,
    scenes,
    changeovers,
    members,
    can_plan_build_day: canPlan,
}: {
    elements: SetElement[];
    scenes: SetScene[];
    changeovers: Changeover[];
    members: WorkOwner[];
    can_plan_build_day: boolean;
}) {
    const production = usePage().props.currentProduction;
    const { opened, open, close } = useOpened(elements);
    const [sceneId, setSceneId] = useState<number | null>(null);

    if (!production) {
        return null;
    }

    const { slug, can } = production;
    const canEdit = can.manage.includes('set');
    const hasCosts = can.see_costs.includes('set');
    const { done, total } = countOf(elements);
    const cost = costOf(elements);
    const scene = scenes.find(({ id }) => id === sceneId);
    const index = elements.findIndex(({ id }) => id === opened?.id);

    const fields = (errors: Record<string, string>, element?: SetElement) => (
        <>
            <Field name="name" label={t('field.name')} error={errors.name}>
                <Input
                    id="name"
                    name="name"
                    defaultValue={element?.name}
                    required
                />
            </Field>
            <WorkFields
                kind="element"
                work={element}
                members={members}
                hasCosts={hasCosts}
                errors={errors}
            />
        </>
    );

    const move = (element: SetElement, by: number) =>
        router.put(
            elementRoutes.move({ production: slug, setElement: element.id }),
            { by },
            { preserveScroll: true, preserveState: true },
        );

    return (
        <DepartmentsPage
            title={t('set.title')}
            subtitle={[
                total === 1
                    ? t('set.count_one')
                    : t('set.count_many', { count: total }),
                t('work.done_of', { count: done }),
                cost !== null && euro(cost),
            ]}
            actions={
                <>
                    {canPlan && (
                        <Button variant="outline" asChild>
                            <Link
                                href={planEvent(slug, {
                                    query: { kind: 'build_day' },
                                })}
                            >
                                {t('set.plan_build_day')}
                            </Link>
                        </Button>
                    )}
                    {canEdit && (
                        <FormDialog
                            title={t('set.add_element')}
                            submitLabel={t('common.add')}
                            trigger={<Button>{t('set.add_element')}</Button>}
                            form={elementRoutes.store.form(slug)}
                            fields={(errors) => fields(errors)}
                        />
                    )}
                </>
            }
        >
            <div className="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_22rem]">
                {elements.length === 0 ? (
                    <p className="text-muted">{t('set.empty')}</p>
                ) : (
                    <WorkTable
                        label={t('set.element')}
                        name={({ name }) => name}
                        rows={elements}
                        onOpen={open}
                        columns={[
                            {
                                label: t('work.scenes'),
                                cell: ({ scenes }) =>
                                    scenes
                                        .map(({ number }) => number)
                                        .join(', '),
                            },
                            {
                                label: t('work.owner'),
                                isWide: true,
                                cell: ({ owner }) =>
                                    owner ?? (
                                        <span className="text-muted">
                                            {t('work.nobody')}
                                        </span>
                                    ),
                            },
                            {
                                label: t('work.status'),
                                cell: (element) => (
                                    <WorkStatus kind="element" work={element} />
                                ),
                            },
                            ...(cost === null
                                ? []
                                : [
                                      {
                                          label: t('work.costs'),
                                          isWide: true,
                                          isNumber: true,
                                          cell: ({ cost_cents }: SetElement) =>
                                              cost_cents
                                                  ? euro(cost_cents)
                                                  : null,
                                      },
                                  ]),
                        ]}
                    />
                )}
                <section className="rounded-lg border bg-surface">
                    <div className="flex items-center justify-between gap-3 border-b-1 border-soft p-3 md:p-4">
                        <h2 className="text-lg font-bold">
                            {t('set.per_scene')}
                        </h2>
                        <Button variant="outline" asChild>
                            <a
                                href={print.url({
                                    production: slug,
                                    document: 'changeovers',
                                })}
                            >
                                {t('set.print')}
                            </a>
                        </Button>
                    </div>
                    {scenes.length === 0 && (
                        <p className="p-4 text-muted">{t('script.empty')}</p>
                    )}
                    <ul className="divide-y-1 divide-soft">
                        {scenes.map((each) => (
                            <li key={each.id}>
                                <button
                                    type="button"
                                    onClick={() => setSceneId(each.id)}
                                    className="flex min-h-14 w-full items-center gap-3 px-3 py-2 text-left -outline-offset-2 hover:bg-soft md:px-4"
                                >
                                    <span className="min-w-0 flex-1">
                                        <span className="block font-semibold break-words">
                                            {t('order.numbered', {
                                                number: each.number,
                                                title: each.title,
                                            })}
                                        </span>
                                        {each.setting && (
                                            <span className="block text-small text-muted">
                                                {each.setting}
                                            </span>
                                        )}
                                    </span>
                                    <Pieces
                                        changeover={changeovers.find(
                                            ({ to }) => to.id === each.id,
                                        )}
                                    />
                                </button>
                            </li>
                        ))}
                    </ul>
                </section>
            </div>
            {scene && (
                <SetScenePanel
                    production={slug}
                    scene={scene}
                    changeover={changeovers.find(({ to }) => to.id === sceneId)}
                    elements={elements}
                    known={knownStates(scenes)}
                    canEdit={canEdit}
                    onClose={() => setSceneId(null)}
                />
            )}
            {opened && (
                <WorkDetail
                    kind="element"
                    name={opened.name}
                    work={opened}
                    form={elementRoutes.update.form({
                        production: slug,
                        setElement: opened.id,
                    })}
                    fields={(errors) => fields(errors, opened)}
                    onRemove={
                        opened.is_marked
                            ? undefined
                            : elementRoutes.destroy({
                                  production: slug,
                                  setElement: opened.id,
                              })
                    }
                    removeWarning={t('set.remove_warning')}
                    onClose={close}
                >
                    {!opened.photo && (
                        <BorrowedPhoto pieces={opened.inventory} />
                    )}
                    {(opened.photo || opened.can_edit) && (
                        <Photo
                            name={opened.name}
                            url={elementRoutes.photo.url({
                                production: slug,
                                setElement: opened.id,
                            })}
                            tag={opened.photo}
                            canEdit={opened.can_edit}
                            className="w-48"
                        />
                    )}
                    <Facts>
                        {opened.is_orphaned && opened.can_edit && (
                            <Fact label={t('work.status')}>
                                <WorkStatus kind="element" work={opened} />
                            </Fact>
                        )}
                        <Fact label={t('work.scenes')}>
                            {opened.scenes
                                .map(({ number }) => number)
                                .join(', ') || '-'}
                        </Fact>
                    </Facts>
                    <FromInventory
                        subject={{
                            type: 'set_element',
                            id: opened.id,
                            name: opened.name,
                        }}
                        pieces={opened.inventory}
                        canEdit={opened.can_edit}
                    />
                    {opened.can_edit && elements.length > 1 && (
                        <div className="flex gap-1">
                            <Button
                                variant="outline"
                                size="icon"
                                disabled={index === 0}
                                aria-label={`${t('common.move_up')}: ${opened.name}`}
                                onClick={() => move(opened, -1)}
                            >
                                <ArrowUp aria-hidden="true" />
                            </Button>
                            <Button
                                variant="outline"
                                size="icon"
                                disabled={index === elements.length - 1}
                                aria-label={`${t('common.move_down')}: ${opened.name}`}
                                onClick={() => move(opened, 1)}
                            >
                                <ArrowDown aria-hidden="true" />
                            </Button>
                        </div>
                    )}
                </WorkDetail>
            )}
        </DepartmentsPage>
    );
}

/** '6 stukken · 2:05' */
function Pieces({ changeover }: { changeover?: Changeover }) {
    if (!changeover || changeover.changes.length === 0) {
        return null;
    }

    const { changes, seconds, is_tight } = changeover;

    return (
        <Pill tone={is_tight ? 'negative' : 'outline'}>
            {[
                changes.length === 1
                    ? t('set.piece')
                    : t('set.pieces', { count: changes.length }),
                seconds !== null && duration(seconds),
                is_tight && t('set.too_long'),
            ]
                .filter(Boolean)
                .join(' · ')}
        </Pill>
    );
}
