import { router, usePage, usePoll } from '@inertiajs/react';
import { ChevronRight, Ellipsis } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import DisplayLink from '@/components/display/link';
import Field from '@/components/field';
import FormDialog from '@/components/form-dialog';
import type { HangKind, IdeaAction } from '@/components/idea-card';
import IdeaCard from '@/components/idea-card';
import { HangDialog, MakeDialog } from '@/components/idea-dialogs';
import IdeaEntry from '@/components/idea-entry';
import Photo from '@/components/photo';
import ScriptPage from '@/components/script-page';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input, Textarea } from '@/components/ui/input';
import { useIdeaDrag } from '@/hooks/use-idea-drag';
import { useIdeaQueue } from '@/hooks/use-idea-queue';
import { t } from '@/lib/i18n';
import type { Place } from '@/lib/ideas';
import {
    ideaName,
    ideasIn,
    isSame,
    neighbour,
    newPlace,
    parkedPlace,
    placeOf,
    placesOn,
} from '@/lib/ideas';
import { cn } from '@/lib/utils';
import { planVisit } from '@/lib/visits';
import * as stackRoutes from '@/routes/productions/idea-stacks';
import { destroy, move, photo, update } from '@/routes/productions/ideas';
import type { Idea, IdeaScene, IdeaStack } from '@/types';

/** How soon the ideas of someone else are there. */
const POLL_MS = 10_000;

type StackAction = { kind: 'rename' | 'remove_stack'; stack: IdeaStack };

export default function Ideas({
    stacks,
    ideas,
    scenes,
    characters,
}: {
    stacks: IdeaStack[];
    ideas: Idea[];
    /** Both to hang an idea on. */
    scenes: IdeaScene[];
    characters: { id: number; name: string }[];
}) {
    const production = usePage().props.currentProduction;
    const [text, setText] = useState('');
    const [action, setAction] = useState<IdeaAction | StackAction | null>(null);
    const { waiting, add } = useIdeaQueue(production?.slug ?? '', (refused) =>
        setText((now) => [refused, now].filter(Boolean).join('\n')),
    );
    const place = (id: number, to: Place, before: number | null = null) =>
        router.put(
            move({ production: production!.slug, idea: id }),
            { ...to, before },
            planVisit,
        );
    const drag = useIdeaDrag(place);
    usePoll(POLL_MS, { only: ['ideas', 'stacks'] });

    if (!production) {
        return null;
    }

    const { slug, closed_on: closed } = production;
    const canChange = !closed;
    const places = placesOn(stacks, {
        fresh: t('ideas.fresh'),
        parked: t('ideas.parked'),
    });
    const parked = ideasIn(ideas, parkedPlace);
    const count = ideas.length - parked.length;
    const close = () => setAction(null);
    // As it is now, also after a photo was added to it.
    const edited =
        action?.kind === 'edit' &&
        ideas.find(({ id }) => id === action.idea.id);

    const hangs: HangKind[] = [
        ...(scenes.length > 0 ? (['hang_scene'] as const) : []),
        ...(characters.length > 0 ? (['hang_character'] as const) : []),
    ];
    const cards = (list: Idea[]) =>
        list.map((idea, index) => (
            <IdeaCard
                key={idea.id}
                production={slug}
                idea={idea}
                places={places}
                canChange={canChange}
                hangs={hangs}
                isFirst={index === 0}
                isLast={index === list.length - 1}
                isDragged={drag.dragged === idea.id}
                isTarget={drag.isTarget(placeOf(idea), idea.id)}
                handlers={drag.card(idea.id)}
                onMove={(by) =>
                    place(idea.id, placeOf(idea), neighbour(list, idea.id, by))
                }
                onPlace={(to) => place(idea.id, to)}
                onAction={setAction}
            />
        ));

    const moveStack = (stack: IdeaStack, position: number) =>
        router.put(
            stackRoutes.move({ production: slug, ideaStack: stack.id }),
            { position },
            planVisit,
        );

    return (
        <ScriptPage
            title={t('ideas.title')}
            subtitle={
                count === 1
                    ? t('ideas.count_one')
                    : t('ideas.count_many', { count })
            }
            actions={
                <>
                    <DisplayLink production={slug} />
                    {canChange && (
                        <FormDialog
                            title={t('ideas.add_stack')}
                            submitLabel={t('common.add')}
                            trigger={
                                <Button variant="outline">
                                    {t('ideas.add_stack')}
                                </Button>
                            }
                            form={stackRoutes.store.form(slug)}
                            fields={(errors) => <StackField errors={errors} />}
                        />
                    )}
                </>
            }
        >
            {canChange && (
                <IdeaEntry text={text} onChange={setText} onAdd={add} />
            )}
            <div className="grid items-start gap-3.5 md:grid-cols-2 xl:grid-cols-4">
                {places.slice(0, -1).map(({ name, place: to }) => {
                    const list = ideasIn(ideas, to);
                    const index = stacks.findIndex(
                        ({ id }) => id === to.stack_id,
                    );
                    const isNew = isSame(to, newPlace);

                    return (
                        <Pile
                            key={to.stack_id ?? 'new'}
                            name={name}
                            count={list.length + (isNew ? waiting.length : 0)}
                            isTarget={drag.isTarget(to, null)}
                            handlers={drag.pile(to)}
                            menu={
                                canChange &&
                                !isNew && (
                                    <StackMenu
                                        name={name}
                                        isFirst={index === 0}
                                        isLast={index === stacks.length - 1}
                                        onMove={(by) =>
                                            moveStack(stacks[index], index + by)
                                        }
                                        onAction={(kind) =>
                                            setAction({
                                                kind,
                                                stack: stacks[index],
                                            })
                                        }
                                    />
                                )
                            }
                        >
                            {isNew &&
                                [...waiting].reverse().map((idea, at) => (
                                    <p
                                        key={waiting.length - at}
                                        className="rounded-lg border bg-surface p-3 break-words whitespace-pre-line opacity-60 md:rounded-md"
                                    >
                                        {idea || t('ideas.photo')}
                                    </p>
                                ))}
                            {cards(list)}
                        </Pile>
                    );
                })}
            </div>
            <Parked
                count={parked.length}
                isTarget={drag.isTarget(parkedPlace, null)}
                handlers={drag.pile(parkedPlace)}
                hasLinked={parked.some(
                    ({ id }) => `#idea-${id}` === location.hash,
                )}
            >
                {cards(parked)}
            </Parked>

            {edited && (
                <FormDialog
                    open
                    onOpenChange={close}
                    title={t('ideas.edit')}
                    form={update.form({ production: slug, idea: edited.id })}
                    fields={(errors) => (
                        <IdeaFields
                            production={slug}
                            idea={edited}
                            errors={errors}
                        />
                    )}
                />
            )}
            {action?.kind === 'make' && (
                <MakeDialog
                    production={slug}
                    idea={action.idea}
                    kind={action.thing}
                    onClose={close}
                />
            )}
            {(action?.kind === 'hang_scene' ||
                action?.kind === 'hang_character') && (
                <HangDialog
                    production={slug}
                    idea={action.idea}
                    kind={action.kind}
                    things={
                        action.kind === 'hang_character'
                            ? characters
                            : scenes.map(({ id, number, title }) => ({
                                  id,
                                  name: [number, title]
                                      .filter(Boolean)
                                      .join(' '),
                              }))
                    }
                    onClose={close}
                />
            )}
            {action?.kind === 'rename' && (
                <FormDialog
                    open
                    onOpenChange={close}
                    title={t('ideas.rename_stack')}
                    form={stackRoutes.update.form({
                        production: slug,
                        ideaStack: action.stack.id,
                    })}
                    fields={(errors) => (
                        <StackField name={action.stack.name} errors={errors} />
                    )}
                />
            )}
            <ConfirmDialog
                open={action?.kind === 'remove'}
                onOpenChange={close}
                title={t('ideas.remove')}
                description={`${
                    action?.kind === 'remove'
                        ? ideaName(action.idea) || t('ideas.photo')
                        : ''
                }. ${t('common.irreversible')}`}
                onConfirm={() =>
                    action?.kind === 'remove' &&
                    router.delete(
                        destroy({ production: slug, idea: action.idea.id }),
                        planVisit,
                    )
                }
            />
            <ConfirmDialog
                open={action?.kind === 'remove_stack'}
                onOpenChange={close}
                title={t('order.remove_title', {
                    title:
                        action?.kind === 'remove_stack'
                            ? action.stack.name
                            : '',
                })}
                description={t('ideas.remove_stack_note')}
                onConfirm={() =>
                    action?.kind === 'remove_stack' &&
                    router.delete(
                        stackRoutes.destroy({
                            production: slug,
                            ideaStack: action.stack.id,
                        }),
                        planVisit,
                    )
                }
            />
        </ScriptPage>
    );
}

type PileHandlers = ReturnType<ReturnType<typeof useIdeaDrag>['pile']>;

const pileClass = 'min-w-0 rounded-lg bg-soft p-3 md:rounded-md';
const targetClass = 'outline-2 outline-offset-2 outline-green-bright';

function Pile({
    name,
    count,
    isTarget,
    handlers,
    menu,
    children,
}: {
    name: string;
    count: number;
    isTarget: boolean;
    handlers: PileHandlers;
    menu: ReactNode;
    children: ReactNode;
}) {
    return (
        <section
            aria-label={name}
            {...handlers}
            className={cn(pileClass, isTarget && targetClass)}
        >
            <div className="-mt-1 mb-1.5 flex min-h-9 items-center gap-2 px-0.5">
                <h2 className="min-w-0 flex-1 font-semibold break-words">
                    {name}
                </h2>
                <span>{count}</span>
                {menu}
            </div>
            <div className="flex min-h-11 flex-col gap-2.5">{children}</div>
        </section>
    );
}

function StackMenu({
    name,
    isFirst,
    isLast,
    onMove,
    onAction,
}: {
    name: string;
    isFirst: boolean;
    isLast: boolean;
    onMove: (by: -1 | 1) => void;
    onAction: (kind: StackAction['kind']) => void;
}) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                aria-label={t('common.actions_for', { name })}
                className="-my-2 -mr-2.5 flex size-11 shrink-0 items-center justify-center rounded-md -outline-offset-2 hover:bg-surface"
            >
                <Ellipsis className="size-4" aria-hidden="true" />
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                <DropdownMenuItem onSelect={() => onAction('rename')}>
                    {t('ideas.rename_stack')}
                </DropdownMenuItem>
                <DropdownMenuItem
                    disabled={isFirst}
                    onSelect={() => onMove(-1)}
                >
                    {t('scene_plan.earlier')}
                </DropdownMenuItem>
                <DropdownMenuItem disabled={isLast} onSelect={() => onMove(1)}>
                    {t('scene_plan.later')}
                </DropdownMenuItem>
                <DropdownMenuItem onSelect={() => onAction('remove_stack')}>
                    {t('common.remove')}
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

/** What was put aside, out of the way but not gone. */
function Parked({
    count,
    isTarget,
    handlers,
    hasLinked,
    children,
}: {
    count: number;
    isTarget: boolean;
    handlers: PileHandlers;
    hasLinked: boolean;
    children: ReactNode;
}) {
    const [isOpen, setIsOpen] = useState(hasLinked);

    return (
        <section
            aria-label={t('ideas.parked')}
            {...handlers}
            className={cn(pileClass, 'py-1', isTarget && targetClass)}
        >
            <h2>
                <button
                    type="button"
                    aria-expanded={isOpen}
                    onClick={() => setIsOpen(!isOpen)}
                    className="flex min-h-11 w-full items-center gap-2 rounded-sm font-semibold -outline-offset-2"
                >
                    <ChevronRight
                        className={cn('size-4', isOpen && 'rotate-90')}
                        aria-hidden="true"
                    />
                    {t('ideas.parked')}
                    <span className="font-normal">{count}</span>
                </button>
            </h2>
            {isOpen && (
                <div className="grid items-start gap-2.5 pb-2 md:grid-cols-2 xl:grid-cols-4">
                    {children}
                </div>
            )}
        </section>
    );
}

function StackField({
    name,
    errors,
}: {
    name?: string;
    errors: Record<string, string>;
}) {
    return (
        <Field name="name" label={t('field.name')} error={errors.name}>
            <Input
                id="name"
                name="name"
                maxLength={100}
                defaultValue={name}
                required
            />
        </Field>
    );
}

function IdeaFields({
    production,
    idea,
    errors,
}: {
    production: string;
    idea: Idea;
    errors: Record<string, string>;
}) {
    return (
        <>
            <Field name="text" label={t('ideas.text')} error={errors.text}>
                <Textarea
                    id="text"
                    name="text"
                    rows={5}
                    maxLength={5000}
                    defaultValue={idea.text ?? ''}
                />
            </Field>
            <Field name="url" label={t('ideas.link')} error={errors.url}>
                <Input
                    id="url"
                    name="url"
                    type="url"
                    maxLength={2000}
                    defaultValue={idea.url ?? ''}
                />
            </Field>
            <Photo
                name={ideaName(idea) || t('ideas.photo')}
                url={photo.url({ production, idea: idea.id })}
                tag={idea.photo}
                canEdit
                className="max-w-60"
            />
        </>
    );
}
