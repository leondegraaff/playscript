import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import DepartmentsPage from '@/components/departments-page';
import Field from '@/components/field';
import FormDialog from '@/components/form-dialog';
import GroupFilter from '@/components/group-filter';
import Pill from '@/components/pill';
import SavedInput from '@/components/saved-input';
import { Button } from '@/components/ui/button';
import { Input, Select } from '@/components/ui/input';
import WorkDetail, { Fact, Facts } from '@/components/work-detail';
import WorkFields from '@/components/work-fields';
import WorkStatus from '@/components/work-status';
import WorkTable from '@/components/work-table';
import { useOpened } from '@/hooks/use-opened';
import { t } from '@/lib/i18n';
import { countOf } from '@/lib/work';
import * as cueRoutes from '@/routes/productions/cues';
import { show as print } from '@/routes/productions/print';
import { tech } from '@/routes/productions/set';
import type { Cue, SceneRef, WorkOwner } from '@/types';

type TechScene = SceneRef & {
    tech: Partial<Record<'light' | 'music', string>>;
};

type Filter = 'all' | 'light' | 'sound' | 'open';

const filters: { key: Filter; label: string }[] = [
    { key: 'all', label: t('cues.all') },
    { key: 'light', label: t('cues.light') },
    { key: 'sound', label: t('cues.sound') },
    { key: 'open', label: t('cues.open') },
];

const isShown = (cue: Cue, filter: Filter) =>
    filter === 'all' ||
    (filter === 'open'
        ? cue.group !== 'done' && !cue.is_orphaned
        : cue.kind === filter);

export default function TechPage({
    cues,
    scenes,
    version,
    members,
}: {
    /** In the order of the script. */
    cues: Cue[];
    scenes: TechScene[];
    version: string | null;
    members: WorkOwner[];
}) {
    const production = usePage().props.currentProduction;
    const [filter, setFilter] = useState<Filter>('all');
    const { opened, open, close } = useOpened(cues);

    if (!production) {
        return null;
    }

    const { slug, can } = production;
    const canEdit = can.manage.includes('tech');
    const { done, total } = countOf(cues);
    const shown = cues.filter((cue) => isShown(cue, filter));

    const fields = (errors: Record<string, string>, cue?: Cue) => (
        <>
            {!cue && (
                <Field name="kind" label={t('cues.kind')} error={errors.kind}>
                    <Select id="kind" name="kind">
                        {(['light', 'sound'] as const).map((kind) => (
                            <option key={kind} value={kind}>
                                {t(`cues.${kind}`)}
                            </option>
                        ))}
                    </Select>
                </Field>
            )}
            {(!cue || cue.script_text === null) && (
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field
                        name="scene_id"
                        label={t('cues.scene')}
                        error={errors.scene_id}
                    >
                        <Select
                            id="scene_id"
                            name="scene_id"
                            defaultValue={cue?.scene?.id}
                            required
                        >
                            {scenes.map(({ id, number, title }) => (
                                <option key={id} value={id}>
                                    {t('order.numbered', { number, title })}
                                </option>
                            ))}
                        </Select>
                    </Field>
                    <Field
                        name="moment"
                        label={t('cues.moment')}
                        error={errors.moment}
                    >
                        <Input
                            id="moment"
                            name="moment"
                            list="moments"
                            defaultValue={cue?.moment ?? t('cues.at_start')}
                            required
                        />
                        <datalist id="moments">
                            {(
                                [
                                    'cues.at_start',
                                    'cues.whole_scene',
                                    'cues.at_end',
                                ] as const
                            ).map((moment) => (
                                <option key={moment} value={t(moment)} />
                            ))}
                        </datalist>
                    </Field>
                </div>
            )}
            <Field
                name="description"
                label={t('cues.what')}
                error={errors.description}
            >
                <Input
                    id="description"
                    name="description"
                    maxLength={255}
                    defaultValue={cue?.description ?? ''}
                    placeholder={cue?.script_text ?? undefined}
                    required={!cue || cue.script_text === null}
                />
            </Field>
            <WorkFields
                kind="cue"
                work={cue}
                members={members}
                hasCosts={false}
                errors={errors}
            />
        </>
    );

    return (
        <DepartmentsPage
            title={t('cues.title')}
            subtitle={[
                version ?? false,
                total === 1
                    ? t('cues.count_one')
                    : t('cues.count_many', { count: total }),
                t('cues.programmed', { count: done }),
            ]}
            actions={
                canEdit &&
                scenes.length > 0 && (
                    <FormDialog
                        title={t('cues.add')}
                        submitLabel={t('common.add')}
                        trigger={<Button>{t('cues.add')}</Button>}
                        form={cueRoutes.store.form(slug)}
                        fields={(errors) => fields(errors)}
                    />
                )
            }
        >
            {cues.length === 0 ? (
                <p className="text-muted">{t('cues.empty')}</p>
            ) : (
                <>
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <div className="flex flex-wrap gap-2">
                            <GroupFilter
                                groups={filters}
                                chosen={filter}
                                onChoose={(key) => setFilter(key as Filter)}
                            />
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {canEdit && (
                                <ConfirmDialog
                                    title={t('cues.renumber_title')}
                                    description={t('cues.renumber_warning')}
                                    confirmLabel={t('cues.renumber')}
                                    onConfirm={() =>
                                        router.put(
                                            cueRoutes.renumber(slug),
                                            {},
                                            {
                                                preserveScroll: true,
                                                preserveState: true,
                                            },
                                        )
                                    }
                                >
                                    <Button variant="outline">
                                        {t('cues.renumber')}
                                    </Button>
                                </ConfirmDialog>
                            )}
                            <Button variant="outline" asChild>
                                <a
                                    href={print.url({
                                        production: slug,
                                        document: 'cues',
                                    })}
                                >
                                    {t('cues.print')}
                                </a>
                            </Button>
                            <Button variant="chosen" asChild>
                                <Link href={cueRoutes.follow(slug)}>
                                    {t('cues.follow')}
                                </Link>
                            </Button>
                        </div>
                    </div>
                    {shown.length === 0 ? (
                        <p className="text-muted">{t('work.nothing_found')}</p>
                    ) : (
                        <WorkTable
                            label={t('cues.cue')}
                            name={({ label }) => label}
                            rows={shown}
                            onOpen={open}
                            columns={[
                                {
                                    label: t('cues.kind'),
                                    isWide: true,
                                    cell: ({ kind }) => (
                                        <Pill tone="outline">
                                            {t(`cues.${kind}`)}
                                        </Pill>
                                    ),
                                },
                                {
                                    label: t('cues.scene'),
                                    isWide: true,
                                    cell: ({ scene }) => scene?.number,
                                },
                                {
                                    label: t('cues.moment'),
                                    isWide: true,
                                    cell: ({ moment }) => moment,
                                },
                                {
                                    label: t('cues.what'),
                                    cell: ({ text }) => (
                                        <span className="font-semibold break-words">
                                            {text}
                                        </span>
                                    ),
                                },
                                {
                                    label: t('work.status'),
                                    cell: (cue) => (
                                        <WorkStatus kind="cue" work={cue} />
                                    ),
                                },
                            ]}
                        />
                    )}
                </>
            )}
            {scenes.length > 0 && (
                <section className="rounded-lg border bg-surface">
                    <h2 className="border-b-1 border-soft p-4 text-lg font-bold">
                        {t('cues.per_scene')}
                    </h2>
                    <ul className="divide-y-1 divide-soft">
                        {scenes.map((scene) => (
                            <TechStates
                                key={scene.id}
                                production={slug}
                                scene={scene}
                                canEdit={canEdit}
                            />
                        ))}
                    </ul>
                </section>
            )}
            {opened && (
                <WorkDetail
                    kind="cue"
                    name={`${opened.label} · ${opened.text}`}
                    work={opened}
                    form={cueRoutes.update.form({
                        production: slug,
                        cue: opened.id,
                    })}
                    fields={(errors) => fields(errors, opened)}
                    onRemove={
                        opened.can_remove
                            ? cueRoutes.destroy({
                                  production: slug,
                                  cue: opened.id,
                              })
                            : undefined
                    }
                    onClose={close}
                >
                    <Facts>
                        {opened.is_orphaned && opened.can_edit && (
                            <Fact label={t('work.status')}>
                                <WorkStatus kind="cue" work={opened} />
                            </Fact>
                        )}
                        <Fact label={t('cues.kind')}>
                            {t(`cues.${opened.kind}`)}
                        </Fact>
                        {opened.scene && (
                            <Fact label={t('cues.scene')}>
                                {t('order.numbered', opened.scene)}
                            </Fact>
                        )}
                        {opened.moment && (
                            <Fact label={t('cues.moment')}>
                                {opened.moment}
                            </Fact>
                        )}
                    </Facts>
                </WorkDetail>
            )}
        </DepartmentsPage>
    );
}

/** How light and music are when a scene starts. */
function TechStates({
    production,
    scene,
    canEdit,
}: {
    production: string;
    scene: TechScene;
    canEdit: boolean;
}) {
    const { number } = scene;
    const title = t('order.numbered', { number, title: scene.title });

    return (
        <li className="grid items-center gap-2 px-4 py-3 md:grid-cols-[1fr_1.5fr_1.5fr]">
            <span className="font-semibold break-words">{title}</span>
            {(['light', 'music'] as const).map((kind) => (
                <label key={kind} className="grid gap-1">
                    <span className="text-small text-muted">
                        {t(`set.${kind}`)}
                    </span>
                    <SavedInput
                        aria-label={`${title}: ${t(`set.${kind}`)}`}
                        value={scene.tech[kind] ?? ''}
                        disabled={!canEdit}
                        onSave={(name) =>
                            router.put(
                                tech({ production, scene: scene.id }),
                                { kind, name: name || null },
                                { preserveScroll: true, preserveState: true },
                            )
                        }
                    />
                </label>
            ))}
        </li>
    );
}
