import { toggleMark } from '@tiptap/pm/commands';
import { redo, undo } from '@tiptap/pm/history';
import type { Command } from '@tiptap/pm/state';
import type { ReactNode } from 'react';
import type { AnnotationAttrs } from './annotations';
import {
    setGeneration,
    setPart,
    setSpeaker,
    setType,
    toggleDirection,
} from './commands';
import Menu from './menu';
import type { BlockType } from './schema';
import type { Speaker } from './speakers';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { AnnotationKind, Letter, ScenePart } from '@/types';

export type ToolbarState = {
    type: BlockType;
    characterId: number | null;
    generationId: number | null;
    speaker: string | null;
    partId: number | null;
    canUndo: boolean;
    canRedo: boolean;
    isBold: boolean;
    isDirection: boolean;
    isUnderlined: boolean;
    /** The marks at the cursor, one per kind. */
    marked: Partial<Record<AnnotationKind, AnnotationAttrs>>;
    hasSelection: boolean;
};

const types: BlockType[] = ['free', 'dialogue', 'direction', 'heading'];

const pill =
    'min-h-11 shrink-0 rounded-pill border px-3 whitespace-nowrap hover:bg-soft disabled:opacity-50 disabled:hover:bg-transparent -outline-offset-2';

export default function Toolbar({
    state,
    speakers,
    parts,
    generations,
    canEdit,
    kinds,
    run,
    onMark,
    onComment,
    focusText,
}: {
    state: ToolbarState;
    speakers: Speaker[];
    parts: ScenePart[];
    generations: Letter[];
    canEdit: boolean;
    /** The marks this member may place. */
    kinds: AnnotationKind[];
    run: (command: Command) => void;
    onMark: (kind: AnnotationKind) => void;
    onComment: () => void;
    focusText: () => void;
}) {
    const current = speakers.find(({ id }) => id === state.characterId);
    const letter = generations.find(({ id }) => id === state.generationId);
    const partIndex = parts.findIndex(({ id }) => id === state.partId);
    const partLabel = (part: ScenePart, index: number) =>
        t('order.part', { number: index + 1, title: part.title });

    return (
        <div
            role="toolbar"
            aria-label={t('editor.toolbar')}
            className="flex items-center gap-1.5 overflow-x-auto border-b bg-surface px-4 py-2 md:flex-wrap"
        >
            {(canEdit || kinds.length > 0) && (
                <>
                    <Tool disabled={!state.canUndo} onClick={() => run(undo)}>
                        {t('editor.undo')}
                    </Tool>
                    <Tool disabled={!state.canRedo} onClick={() => run(redo)}>
                        {t('editor.redo')}
                    </Tool>
                    <Divider />
                </>
            )}
            {canEdit && (
                <>
                    <Menu
                        trigger={`${t(`block_type.${state.type}`)} ▾`}
                        label={`${t('editor.type')}: ${t(`block_type.${state.type}`)}`}
                        className={cn(pill, 'font-semibold')}
                        items={types.map((type) => ({
                            label: t(`block_type.${type}`),
                            isCurrent: type === state.type,
                            toText: true,
                            onSelect: () => run(setType(type)),
                        }))}
                        focusText={focusText}
                    />
                    {state.type === 'dialogue' && speakers.length > 0 && (
                        <Menu
                            trigger={`${current?.name ?? state.speaker ?? t('editor.choose_speaker')} ▾`}
                            label={`${t('editor.speaker')}: ${current?.name ?? state.speaker ?? t('editor.none')}`}
                            className={pill}
                            items={speakers.map((speaker) => ({
                                key: speaker.id,
                                label: speaker.name,
                                isCurrent: speaker.id === state.characterId,
                                toText: true,
                                onSelect: () => run(setSpeaker(speaker)),
                            }))}
                            focusText={focusText}
                        />
                    )}
                    {state.type === 'dialogue' && generations.length > 1 && (
                        <Menu
                            trigger={`${letter ? t('editor.generation_of', { letter: letter.letter }) : t('editor.no_generation')} ▾`}
                            label={`${t('editor.generation')}: ${letter?.letter ?? t('editor.none')}`}
                            className={pill}
                            items={[null, ...generations].map((each) => ({
                                key: each?.id ?? 0,
                                label: each
                                    ? t('editor.generation_of', {
                                          letter: each.letter,
                                      })
                                    : t('editor.no_generation'),
                                isCurrent: each?.id === letter?.id,
                                toText: true,
                                onSelect: () =>
                                    run(setGeneration(each?.id ?? null)),
                            }))}
                            focusText={focusText}
                        />
                    )}
                    {parts.length > 0 && (
                        <Menu
                            trigger={`${partIndex < 0 ? t('editor.no_part') : partLabel(parts[partIndex], partIndex)} ▾`}
                            label={`${t('editor.part')}: ${parts[partIndex]?.title ?? t('editor.none')}`}
                            className={pill}
                            items={[
                                {
                                    key: 0,
                                    label: t('editor.no_part'),
                                    isCurrent: partIndex < 0,
                                    toText: true,
                                    onSelect: () => run(setPart(null)),
                                },
                                ...parts.map((part, index) => ({
                                    key: part.id,
                                    label: partLabel(part, index),
                                    isCurrent: index === partIndex,
                                    toText: true,
                                    onSelect: () => run(setPart(part.id)),
                                })),
                            ]}
                            focusText={focusText}
                        />
                    )}
                    <Divider />
                    <Tool
                        label={t('editor.bold')}
                        isPressed={state.isBold}
                        onClick={() =>
                            run((editor, dispatch) =>
                                toggleMark(editor.schema.marks.bold)(
                                    editor,
                                    dispatch,
                                ),
                            )
                        }
                    >
                        <b>B</b>
                    </Tool>
                    <Tool
                        label={t('editor.italic')}
                        isPressed={state.isDirection}
                        onClick={() => run(toggleDirection)}
                    >
                        <i>I</i>
                    </Tool>
                    <Tool
                        label={t('editor.underline')}
                        isPressed={state.isUnderlined}
                        onClick={() =>
                            run((editor, dispatch) =>
                                toggleMark(editor.schema.marks.underline)(
                                    editor,
                                    dispatch,
                                ),
                            )
                        }
                    >
                        <u>U</u>
                    </Tool>
                    <Divider />
                </>
            )}
            {kinds.length > 0 && (
                <>
                    <div
                        role="group"
                        aria-label={t('annotation.mark_as')}
                        className={cn(
                            'gap-1.5',
                            canEdit ? 'hidden xl:flex' : 'flex',
                        )}
                    >
                        {kinds.map((kind) => (
                            <Tool
                                key={kind}
                                isPressed={kind in state.marked}
                                disabled={
                                    !state.hasSelection &&
                                    !(kind in state.marked)
                                }
                                onClick={() => onMark(kind)}
                            >
                                <span
                                    aria-hidden="true"
                                    data-sample={kind}
                                    className="script-sample"
                                />
                                {t(`annotation.${kind}`)}
                            </Tool>
                        ))}
                    </div>
                    {canEdit && (
                        <Menu
                            trigger={`${t('annotation.mark_as')} ▾`}
                            className={cn(pill, 'xl:hidden')}
                            items={kinds.map((kind) => ({
                                label: t(`annotation.${kind}`),
                                isCurrent: kind in state.marked,
                                disabled:
                                    !state.hasSelection &&
                                    !(kind in state.marked),
                                onSelect: () => onMark(kind),
                            }))}
                            focusText={focusText}
                        />
                    )}
                    <Divider />
                </>
            )}
            <Tool onClick={onComment}>{t('comments.comment')}</Tool>
        </div>
    );
}

function Tool({
    label,
    isPressed,
    disabled,
    onClick,
    children,
}: {
    label?: string;
    isPressed?: boolean;
    disabled?: boolean;
    onClick: () => void;
    children: ReactNode;
}) {
    return (
        <button
            type="button"
            aria-label={label}
            aria-pressed={isPressed}
            disabled={disabled}
            // The selection in the text stays.
            onMouseDown={(event) => event.preventDefault()}
            onClick={onClick}
            className={cn(
                pill,
                label && 'min-w-11 border-transparent',
                isPressed &&
                    'border-slate bg-slate text-on-slate hover:bg-slate',
            )}
        >
            {children}
        </button>
    );
}

const Divider = () => (
    <span aria-hidden="true" className="mx-1.5 h-6 w-px shrink-0 bg-line" />
);
