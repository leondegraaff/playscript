import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, MessageSquare, X } from 'lucide-react';
import type { ReactNode } from 'react';
import { useMemo, useState } from 'react';
import RunningOrder from '@/components/running-order';
import type { OrderDialogState } from '@/components/running-order-dialog';
import RunningOrderDialog from '@/components/running-order-dialog';
import SavedText from '@/components/saved-text';
import ViewSelect, { useView } from '@/components/view-select';
import type { CommentTarget, Filter } from '@/editor/comments';
import Comments from '@/editor/comments';
import { openQuestions, unwritten } from '@/editor/questions';
import type { SaveStatus, SceneText } from '@/editor/connection';
import type { MenuItem } from '@/editor/menu';
import Menu from '@/editor/menu';
import { useSceneEditor } from '@/editor/scene-editor';
import type { Speaker } from '@/editor/speakers';
import { useAccountAppearance } from '@/hooks/use-appearance';
import { t } from '@/lib/i18n';
import type { PrintDocument } from '@/lib/print';
import { sceneDocuments } from '@/lib/print';
import { cn } from '@/lib/utils';
import type { CastRole, View } from '@/lib/views';
import { kindsIn, ownRoles } from '@/lib/views';
import { planVisit } from '@/lib/visits';
import { script } from '@/routes/productions';
import { update as updatePlan } from '@/routes/productions/plan';
import {
    index as printIndex,
    show as showPrint,
} from '@/routes/productions/print';
import { compare, index as revisions } from '@/routes/productions/revisions';
import type {
    Comment,
    CurrentProduction,
    Generation,
    RunningOrderRow,
    Scene,
    SceneStart,
    SceneSummary,
    Subjects,
} from '@/types';

type Props = {
    sceneId: number;
    runningOrder: RunningOrderRow[];
    generations: Generation[];
    text: SceneText;
    speakers: Speaker[];
    roles: CastRole[];
    /** The number of the last one. */
    revision: number | null;
    changes: Record<string, number>;
    subjects: Subjects;
    summary: SceneSummary;
    start: SceneStart;
    comments: Comment[];
    commentsVersion: number;
    /** What the writers plan to tell; null for everyone else. */
    plan: { summary: string | null } | null;
};

type Tab = 'comments' | 'scene';

/** Where the panel stands beside the text instead of over it. */
const isWide = () => window.matchMedia('(width >= 80rem)').matches;

export default function ScenePage(props: Props) {
    const production = usePage().props.currentProduction;
    const row = props.runningOrder.find(
        ({ scene }) => scene?.id === props.sceneId,
    );
    useAccountAppearance();

    return production && row?.scene ? (
        <SceneScreen
            key={props.sceneId}
            {...props}
            production={production}
            scene={row.scene}
            rowId={row.id}
        />
    ) : null;
}

function SceneScreen({
    production,
    scene,
    rowId,
    runningOrder,
    generations,
    text,
    speakers,
    roles,
    revision,
    changes,
    subjects,
    summary,
    start,
    comments,
    commentsVersion,
    plan,
}: Props & { production: CurrentProduction; scene: Scene; rowId: number }) {
    const canEdit = production.can.edit_script;
    const [tab, setTab] = useState<Tab>(canEdit ? 'scene' : 'comments');
    const [hasPanel, setHasPanel] = useState(isWide);
    const [view, setView] = useView(production, roles);
    const own = useMemo(
        () => ownRoles(view, roles, scene.generations),
        [view, roles, scene.generations],
    );
    // A scene of nobody in particular is for all of them.
    const choices = scene.generations.length ? scene.generations : generations;
    const [target, setTarget] = useState<CommentTarget | null>(null);
    const [threadId, setThreadId] = useState<number | string | null>(null);
    const [filter, setFilter] = useState<Filter>('all');
    const openQuestion = (id: string) => {
        setThreadId(id);
        open('comments');
    };
    const open = (next: Tab) => {
        setTab(next);
        setHasPanel(true);
    };
    const editor = useSceneEditor({
        production: production.slug,
        scene,
        text,
        speakers,
        parts: scene.parts,
        generations: choices,
        canEdit,
        kinds: production.can.annotate,
        subjects,
        summary,
        comments,
        commentsVersion,
        own,
        changes,
        onComment: (target) => {
            setTarget(target);
            setThreadId(null);
            open('comments');
        },
        onThread: (id) => {
            setThreadId(id);
            setFilter('all');
            open('comments');
        },
        onQuestion: openQuestion,
    });
    const [dialog, setDialog] = useState<OrderDialogState | null>(null);
    const [hasOrder, setHasOrder] = useState(true);

    const toggle = (next: Tab) =>
        hasPanel && tab === next ? setHasPanel(false) : open(next);
    const openCount =
        comments.filter(({ resolved }) => !resolved).length +
        unwritten(editor.questions, comments).length;

    /** This scene on paper, for the role that is chosen here. */
    const openPrint = (document: PrintDocument) => {
        const role = view.startsWith('role:') ? view.slice(5) : view;

        window.open(
            showPrint.url(
                { production: production.slug, document },
                {
                    query: {
                        scene: scene.id,
                        ...(document === 'script' &&
                            own.length > 0 && { role }),
                    },
                },
            ),
            '_blank',
        );
    };

    const title = t('editor.scene', {
        number: scene.number,
        title: scene.title,
    });
    const letters = scene.generations.map(({ letter }) => letter);
    const subtitle = [
        letters.length && t('editor.cast', { letters: letters.join(' + ') }),
        scene.setting,
    ].filter(Boolean);

    const item = (label: string, state: OrderDialogState): MenuItem => ({
        label,
        onSelect: () => setDialog(state),
    });
    const menus: [string, MenuItem[]][] = [
        ...(canEdit
            ? ([
                  [
                      t('editor.file'),
                      [
                          item(t('order.edit_scene'), { kind: 'scene', scene }),
                          item(t('order.add_scene'), {
                              kind: 'scene',
                              after: rowId,
                          }),
                      ],
                  ],
                  [t('editor.edit'), editor.editItems],
                  [
                      t('editor.insert'),
                      [
                          ...editor.insertItems,
                          item(t('order.add_part'), {
                              kind: 'part',
                              sceneId: scene.id,
                          }),
                          item(t('order.add_music'), {
                              kind: 'music',
                              after: rowId,
                          }),
                      ],
                  ],
              ] satisfies [string, MenuItem[]][])
            : []),
        [
            t('editor.view'),
            [
                {
                    label: t('order.title'),
                    isCurrent: hasOrder,
                    onSelect: () => setHasOrder(!hasOrder),
                },
                {
                    label: t('comments.title'),
                    isCurrent: hasPanel && tab === 'comments',
                    onSelect: () => toggle('comments'),
                },
                {
                    label: t('editor.this_scene'),
                    isCurrent: hasPanel && tab === 'scene',
                    onSelect: () => toggle('scene'),
                },
            ],
        ],
        [
            t('revision.menu'),
            [
                {
                    label: t('revision.title'),
                    onSelect: () => router.visit(revisions(production.slug)),
                },
                {
                    label: t('revision.compare'),
                    disabled: revision === null,
                    onSelect: () =>
                        router.visit(
                            compare(production.slug, {
                                query: { scene: scene.id },
                            }),
                        ),
                },
            ],
        ],
        [
            t('print.title'),
            [
                ...sceneDocuments.map((document) => ({
                    label: t(`print.document.${document}`),
                    onSelect: () => openPrint(document),
                })),
                {
                    label: t('print.more'),
                    onSelect: () => router.visit(printIndex(production.slug)),
                },
            ],
        ],
    ];

    return (
        <div className="flex h-dvh flex-col">
            <Head title={title} />
            <header className="flex items-center gap-3 border-b bg-surface px-4 py-2">
                <Link
                    href={script(production.slug)}
                    aria-label={t('editor.back')}
                    className="flex size-11 shrink-0 items-center justify-center rounded-pill border hover:bg-soft"
                >
                    <ArrowLeft className="size-5" aria-hidden="true" />
                </Link>
                <div className="min-w-0 flex-1">
                    <div className="flex flex-wrap items-baseline gap-x-3 px-2">
                        <p className="truncate font-serif text-lg font-semibold">
                            {production.title ?? production.name}
                        </p>
                        {revision !== null && (
                            <p className="hidden text-caption text-muted md:block">
                                {t('revision.number', { number: revision })}
                            </p>
                        )}
                        {production.can.annotate.length > 0 && (
                            <Status status={editor.status} />
                        )}
                    </div>
                    <div
                        role="group"
                        aria-label={t('editor.menu')}
                        className="hidden md:flex"
                    >
                        {menus.map(([label, items]) => (
                            <Menu
                                key={label}
                                trigger={label}
                                className="min-h-11 rounded-sm px-2 -outline-offset-2 hover:bg-soft"
                                items={items}
                                focusText={editor.focusText}
                            />
                        ))}
                    </div>
                </div>
                <ViewSelect
                    view={view}
                    roles={roles}
                    onChange={setView}
                    className="hidden w-52 md:block"
                />
                <button
                    type="button"
                    aria-label={t('comments.count', { count: openCount })}
                    aria-expanded={hasPanel}
                    onClick={() => setHasPanel(!hasPanel)}
                    className="flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-md border px-3 hover:bg-soft"
                >
                    <MessageSquare className="size-4" aria-hidden="true" />
                    {openCount > 0 && openCount}
                </button>
            </header>
            <div className="border-b bg-surface px-4 py-2 md:hidden">
                <ViewSelect view={view} roles={roles} onChange={setView} />
            </div>
            {editor.toolbar}

            <div className="flex min-h-0 flex-1">
                {hasOrder && (
                    <nav
                        aria-label={t('order.title')}
                        className="hidden w-64 shrink-0 overflow-y-auto border-r bg-surface p-3 md:block"
                    >
                        <h2 className="px-2 py-2 font-semibold">
                            {t('order.title')}
                        </h2>
                        <RunningOrder
                            production={production.slug}
                            order={runningOrder}
                            generations={generations}
                            canEdit={canEdit}
                            currentSceneId={scene.id}
                        />
                    </nav>
                )}
                <main className="min-w-0 flex-1 overflow-y-auto scroll-smooth md:p-8">
                    <article className="mx-auto min-h-full max-w-185 bg-paper px-4 py-6 md:rounded-page md:border md:px-16 md:py-14 md:shadow-page">
                        <h1 className="text-[1.625rem] leading-tight font-bold">
                            {title}
                        </h1>
                        <p className="mt-2 mb-4 min-h-5 text-muted italic">
                            {subtitle.join(', ')}
                        </p>
                        <div data-shown={kindsIn(view).join(' ')}>
                            {editor.content}
                        </div>
                    </article>
                </main>
                {hasPanel && (
                    <aside
                        aria-label={t(
                            tab === 'comments'
                                ? 'comments.title'
                                : 'editor.this_scene',
                        )}
                        className="fixed inset-y-0 right-0 z-30 w-80 max-w-full overflow-y-auto border-l bg-surface p-4 shadow-lg xl:static xl:shrink-0 xl:shadow-none"
                    >
                        <div className="flex gap-2">
                            <div className="flex flex-1 overflow-hidden rounded-md border">
                                {(['comments', 'scene'] as const).map(
                                    (each) => (
                                        <button
                                            key={each}
                                            type="button"
                                            aria-pressed={tab === each}
                                            onClick={() => setTab(each)}
                                            className={cn(
                                                'min-h-11 flex-1 px-2 text-small -outline-offset-2',
                                                tab === each
                                                    ? 'bg-slate font-semibold text-on-slate'
                                                    : 'hover:bg-soft',
                                            )}
                                        >
                                            {t(
                                                each === 'comments'
                                                    ? 'comments.title'
                                                    : 'editor.this_scene',
                                            )}
                                        </button>
                                    ),
                                )}
                            </div>
                            <button
                                type="button"
                                aria-label={t('common.close')}
                                onClick={() => setHasPanel(false)}
                                className="flex size-12 items-center justify-center rounded-md hover:bg-soft xl:hidden"
                            >
                                <X className="size-5" aria-hidden="true" />
                            </button>
                        </div>
                        {tab === 'comments' ? (
                            <Comments
                                production={production.slug}
                                sceneId={scene.id}
                                comments={comments}
                                target={target}
                                currentId={threadId}
                                order={editor.order}
                                questions={editor.questions}
                                canAsk={production.can.annotate.includes(
                                    'question',
                                )}
                                filter={filter}
                                onFilter={setFilter}
                                onRemoveMark={editor.removeMark}
                                onTargetDone={() => setTarget(null)}
                                onShow={(uid) => {
                                    if (!isWide()) {
                                        setHasPanel(false);
                                    }

                                    editor.showBlock(uid);
                                }}
                            />
                        ) : (
                            <>
                                {plan && (
                                    <Summary
                                        production={production}
                                        scene={scene}
                                        value={plan.summary ?? ''}
                                    />
                                )}
                                <Facts
                                    summary={editor.summary}
                                    questions={openQuestions(
                                        editor.questions,
                                        comments,
                                    )}
                                    onQuestion={openQuestion}
                                    start={start}
                                    view={view}
                                />
                            </>
                        )}
                    </aside>
                )}
            </div>

            <RunningOrderDialog
                production={production.slug}
                order={runningOrder}
                generations={generations}
                state={dialog}
                onClose={() => setDialog(null)}
            />
        </div>
    );
}

/** The core of the scene, beside the text and never in it. */
function Summary({
    production,
    scene,
    value,
}: {
    production: CurrentProduction;
    scene: Scene;
    value: string;
}) {
    return (
        <section className="mt-4 grid gap-1.5">
            <h2 className="text-small text-muted">{t('scene_plan.summary')}</h2>
            {production.closed_on ? (
                <p>{value || t('editor.none')}</p>
            ) : (
                <SavedText
                    value={value}
                    aria-label={t('scene_plan.summary_of', {
                        title: scene.title,
                    })}
                    maxLength={280}
                    onSave={(summary) =>
                        router.patch(
                            updatePlan({
                                production: production.slug,
                                planScene: scene.id,
                            }),
                            { summary },
                            { ...planVisit, only: ['plan'] },
                        )
                    }
                />
            )}
        </section>
    );
}

function Status({ status }: { status: SaveStatus }) {
    return (
        <p
            role="status"
            className={cn(
                'text-caption',
                status === 'failed' || status === 'signed_out'
                    ? 'font-semibold text-negative-fg'
                    : 'text-muted',
            )}
        >
            {t(`editor.${status}`)}
        </p>
    );
}

function Facts({
    summary,
    questions,
    onQuestion,
    start,
    view,
}: {
    summary: SceneSummary;
    questions: { id: string; text: string }[];
    onQuestion: (id: string) => void;
    start: SceneStart;
    view: View;
}) {
    const shown = kindsIn(view);
    const none = t('editor.none');
    const cues = (['light', 'sound', 'music', 'set'] as const).filter((kind) =>
        shown.includes(kind),
    );

    return (
        <dl className="mt-2 divide-y-1 divide-soft">
            <Fact label={t('editor.on_stage')}>
                {summary.on_stage.join(', ') || none}
            </Fact>
            {view === 'all' && summary.unknown.length > 0 && (
                <Fact label={t('editor.unknown_speakers')}>
                    {summary.unknown.join(', ')}
                </Fact>
            )}
            {shown.includes('prop') && (
                <Fact label={t('props.title')}>
                    {summary.props.map(({ name }) => name).join(', ') || none}
                </Fact>
            )}
            {shown.includes('question') && (
                <Fact label={t('editor.questions')}>
                    {questions.length === 0 ? (
                        none
                    ) : (
                        <ul>
                            {questions.map(({ id, text }) => (
                                <li key={id}>
                                    <button
                                        type="button"
                                        onClick={() => onQuestion(id)}
                                        className="min-h-11 rounded-sm text-right font-semibold break-words hover:underline"
                                    >
                                        <span className="line-clamp-2">
                                            {text}
                                        </span>
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}
                </Fact>
            )}
            {shown.includes('light') && start.light && (
                <Fact label={t('set.light')}>{start.light}</Fact>
            )}
            {shown.includes('music') && start.music && (
                <Fact label={t('set.music')}>{start.music}</Fact>
            )}
            {shown.includes('set') && start.set.length > 0 && (
                <Fact label={t('set.scenery')}>
                    <Lines
                        items={start.set.map(
                            ({ element, state }) => `${element}: ${state}`,
                        )}
                    />
                </Fact>
            )}
            {cues
                .filter((kind) => summary[kind].length > 0)
                .map((kind) => (
                    <Fact key={kind} label={t(`annotation.${kind}`)}>
                        <Lines items={summary[kind]} />
                    </Fact>
                ))}
            {view === 'all' && (
                <Fact label={t('editor.free_text')}>
                    {summary.free === 1
                        ? t('editor.paragraphs_one')
                        : t('editor.paragraphs_many', { count: summary.free })}
                </Fact>
            )}
        </dl>
    );
}

function Lines({ items }: { items: string[] }) {
    return (
        <ul className="grid gap-1">
            {items.map((item, index) => (
                <li key={index}>{item}</li>
            ))}
        </ul>
    );
}

function Fact({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="flex justify-between gap-4 py-3 text-small">
            <dt className="shrink-0 text-muted">{label}</dt>
            <dd className="min-w-0 text-right font-semibold break-words">
                {children}
            </dd>
        </div>
    );
}
