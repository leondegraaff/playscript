import { router } from '@inertiajs/react';
import { Extension, isMarkActive } from '@tiptap/core';
import { redo, redoDepth, undo, undoDepth } from '@tiptap/pm/history';
import type { Node } from '@tiptap/pm/model';
import { Fragment, Slice } from '@tiptap/pm/model';
import type { Command, EditorState } from '@tiptap/pm/state';
import { EditorContent, useEditor, useEditorState } from '@tiptap/react';
import type { ReactNode } from 'react';
import { useEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { toast } from 'sonner';
import type { AnnotationDraft } from './annotation-dialog';
import AnnotationDialog from './annotation-dialog';
import {
    addAnnotation,
    annotationsAt,
    changeAnnotation,
    selectedText,
} from './annotations';
import { attrsOf } from './blocks';
import {
    addParagraph,
    currentBlock,
    findBlock,
    keymapPlugins,
    makePlain,
    resolveSpeaker,
    resolveSpeakers,
    toggleMinor,
} from './commands';
import type { CommentTarget } from './comments';
import { targetOf } from './comments';
import type { Access, SaveStatus, SceneText } from './connection';
import { Connection } from './connection';
import ImportDialog from './import-dialog';
import type { MenuItem } from './menu';
import { getJson, postJson, RequestError } from './request';
import { scriptExtensions } from './schema';
import { scriptPlugins, scriptState, setMeta } from './script-plugins';
import type { Question } from './questions';
import { questionsIn } from './questions';
import type { PastedScript } from './scenes';
import { splitScenes } from './scenes';
import { unknownNames, unknownSpeaker, viewPlugin } from './script-view';
import type { Speaker } from './speakers';
import { speakerKey } from './speakers';
import Toolbar from './toolbar';
import { uid } from './uid';
import UnknownSpeaker from './unknown-speaker';
import type { ChoiceRequest, UnknownName } from './unknown-speakers';
import { mergeNames } from './unknown-speakers';
import UnknownSpeakersDialog from './unknown-speakers-dialog';
import { useScriptLanguage } from '@/hooks/use-script-language';
import { t } from '@/lib/i18n';
import { store as storeProp } from '@/routes/productions/props';
import { importMethod, sync } from '@/routes/productions/scenes';
import {
    index as unknownElsewhere,
    store as storeSpeaker,
    update as storeSpeakers,
} from '@/routes/productions/speakers';
import type { OwnRole } from '@/lib/views';
import type {
    AnnotationKind,
    Comment,
    Letter,
    ScenePart,
    SceneSummary,
    Subjects,
} from '@/types';

/** What the page around the text needs from the editor. */
export type EditorHandle = {
    status: SaveStatus;
    summary: SceneSummary;
    /** The paragraphs as they are now. */
    order: string[];
    /** Every marked question, also the resolved ones. */
    questions: Question[];
    showBlock: (uid: string) => void;
    removeMark: (id: string) => void;
    editItems: MenuItem[];
    insertItems: MenuItem[];
    toolbar: ReactNode;
    content: ReactNode;
    focusText: () => void;
};

export function useSceneEditor({
    production,
    scene,
    text,
    speakers,
    parts,
    generations,
    canEdit,
    kinds,
    subjects: startSubjects,
    summary: startSummary,
    comments,
    commentsVersion,
    own,
    changes,
    onComment,
    onThread,
    onQuestion,
}: {
    production: string;
    scene: { id: number; number: string; title: string };
    text: SceneText;
    speakers: Speaker[];
    parts: ScenePart[];
    /** Who may say a line in this scene. */
    generations: Letter[];
    canEdit: boolean;
    kinds: AnnotationKind[];
    subjects: Subjects;
    summary: SceneSummary;
    comments: Comment[];
    commentsVersion: number;
    /** In which revision a paragraph last changed, by its uid. */
    changes: Record<string, number>;
    /** The roles whose lines stand out; the same list while nothing changes. */
    own: OwnRole[];
    onComment: (target: CommentTarget) => void;
    onThread: (id: number) => void;
    /** Gets the id of the mark. */
    onQuestion: (id: string) => void;
}): EditorHandle {
    const sceneId = scene.id;
    const [pasted, setPasted] = useState<
        (PastedScript & { slice: Slice }) | null
    >(null);
    const [unknown, setUnknown] = useState<UnknownName[] | null>(null);
    const [status, setStatus] = useState<SaveStatus>('saved');
    const [summary, setSummary] = useState(startSummary);
    const [subjects, setSubjects] = useState(startSubjects);
    const [draft, setDraft] = useState<AnnotationDraft | null>(null);
    const access: Access = canEdit
        ? 'edit'
        : kinds.length > 0
          ? 'annotate'
          : 'read';
    const [isAsking, setIsAsking] = useState(false);
    const [asker] = useState(() => {
        const element = document.createElement('div');
        element.contentEditable = 'false';

        return element;
    });
    const connection = useRef<Connection | null>(null);
    const seenComments = useRef(commentsVersion);
    const openThread = useRef(onThread);
    const openQuestion = useRef(onQuestion);
    const paste = useRef<(slice: Slice) => boolean>(() => false);

    const language = useScriptLanguage();
    const editor = useEditor({
        editable: canEdit,
        injectCSS: false,
        // These bring their own idea of a paragraph.
        enableCoreExtensions: { keymap: false, clipboardTextSerializer: false },
        editorProps: {
            attributes: {
                class: 'script-text',
                lang: language,
                'aria-label': t('editor.text'),
                ...(canEdit
                    ? { role: 'textbox', 'aria-multiline': 'true' }
                    : { role: 'document' }),
            },
        },
        extensions: [
            ...scriptExtensions(
                (attrs) => attrs.speaker ?? t('editor.speaker'),
            ),
            Extension.create({
                name: 'script',
                addProseMirrorPlugins: () => [
                    ...scriptPlugins(speakers, parts, generations),
                    ...keymapPlugins(),
                    viewPlugin(
                        asker,
                        (id) => openThread.current(id),
                        (id) => openQuestion.current(id),
                        (slice) => paste.current(slice),
                    ),
                ],
            }),
        ],
        onTransaction: ({ transaction }) =>
            connection.current?.onTransaction(transaction),
        onFocus: ({ editor }) =>
            connection.current?.onTransaction(editor.state.tr),
        onBlur: ({ editor }) =>
            connection.current?.onTransaction(editor.state.tr),
        content: {
            type: 'doc',
            content: text.blocks.length
                ? ordered(text).map((block) => ({
                      type: 'block',
                      attrs: {
                          uid: block.uid,
                          type: block.type,
                          characterId: block.character_id,
                          generationId: block.generation_id,
                          speaker: block.speaker,
                          literal: block.literal,
                          minor: block.minor,
                          partId: block.part_id,
                      },
                      content: block.content,
                  }))
                : [{ type: 'block' }],
        },
    });

    useEffect(() => {
        const active = new Connection(
            editor.view,
            sync.url({ production, scene: sceneId }),
            text,
            access,
            setStatus,
            (answer) => {
                if (answer.summary) {
                    setSummary(answer.summary);
                }

                if (answer.subjects) {
                    setSubjects(answer.subjects);
                }

                if (answer.refused.length > 0 && access === 'annotate') {
                    toast.error(t('annotation.refused'));
                }

                if (answer.comments_version !== seenComments.current) {
                    seenComments.current = answer.comments_version;
                    router.reload({ only: ['comments', 'commentsVersion'] });
                }
            },
        );
        connection.current = active;

        const stopListening = router.on('before', ({ detail }) => {
            const isSamePage =
                detail.visit.url.pathname === window.location.pathname;

            return (
                detail.visit.method !== 'get' ||
                isSamePage ||
                !active.isAtRisk() ||
                window.confirm(t('editor.leave'))
            );
        });

        return () => {
            stopListening();
            active.stop();
            connection.current = null;
        };
        // The text on the page only starts the editor; after that it syncs.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [editor, production, sceneId, access]);

    useEffect(() => {
        openThread.current = onThread;
        openQuestion.current = onQuestion;
    }, [onThread, onQuestion]);

    useEffect(() => {
        seenComments.current = commentsVersion;
    }, [commentsVersion]);

    useEffect(() => {
        editor.view.dispatch(
            setMeta(editor.state.tr, {
                remote: true,
                threads: comments.filter(({ resolved }) => !resolved),
                closed: comments.flatMap(({ resolved, mark_id }) =>
                    resolved && mark_id ? [mark_id] : [],
                ),
            }),
        );
    }, [editor, comments]);

    useEffect(() => {
        editor.view.dispatch(
            setMeta(editor.state.tr, { remote: true, own, changes }),
        );
    }, [editor, own, changes]);

    useEffect(() => {
        editor.view.dispatch(
            setMeta(editor.state.tr, { remote: true, parts, generations }),
        );
    }, [editor, parts, generations]);

    const state = useEditorState({
        editor,
        selector: ({ editor }) => read(editor.state),
    });

    const focusText = () => editor.view.focus();
    // Marking works without the right to type, so also in a read-only view.
    const run = (command: Command) => {
        command(editor.state, editor.view.dispatch, editor.view);
        focusText();
    };

    const assign = async (speaker: string, characterId: number | null) => {
        setIsAsking(true);

        try {
            const answer = await postJson<{
                character_id: number;
                speakers: Speaker[];
            }>(storeSpeaker.url(production), {
                speaker,
                character_id: characterId,
                scene_id: sceneId,
            });
            editor.view.dispatch(
                setMeta(editor.state.tr, {
                    remote: true,
                    speakers: answer.speakers,
                }),
            );
            run(resolveSpeaker(speaker, answer.character_id));
        } catch (error) {
            report(error);
        } finally {
            setIsAsking(false);
        }
    };

    const report = (error: unknown) =>
        toast.error(
            (error instanceof RequestError && error.message) ||
                t('common.something_went_wrong'),
        );

    /** The unknown speakers of every scene in one list. */
    const listUnknown = async (isAsked: boolean) => {
        try {
            const elsewhere = await getJson<{ unknown: UnknownName[] }>(
                unknownElsewhere.url(production, { query: { scene: sceneId } }),
            );
            const names = mergeNames(
                unknownNames(editor.state),
                elsewhere.unknown,
            );

            if (isAsked || names.length > 0) {
                setUnknown(names);
            }
        } catch (error) {
            report(error);
        }
    };

    const assignAll = async (choices: ChoiceRequest[]) => {
        setIsAsking(true);

        try {
            const answer = await postJson<{
                choices: { speaker: string; character_id: number | null }[];
                speakers: Speaker[];
            }>(
                storeSpeakers.url(production),
                { choices, scene_id: sceneId },
                { method: 'PUT' },
            );
            editor.view.dispatch(
                setMeta(editor.state.tr, {
                    remote: true,
                    speakers: answer.speakers,
                }),
            );
            setUnknown(null);
            run(resolveSpeakers(answer.choices));
        } catch (error) {
            report(error);
        } finally {
            setIsAsking(false);
        }
    };

    const insertPasted = (slice: Slice) =>
        editor.view.dispatch(
            editor.state.tr
                .replaceSelection(slice)
                .setMeta('paste', true)
                .scrollIntoView(),
        );

    /** One name is asked about under its line; more go in a list. */
    const askAfterPasting = (before: number) => {
        const now = unknownNames(editor.state).length;

        if (now > before && now > 1) {
            void listUnknown(false);
        }
    };

    useEffect(() => {
        paste.current = (slice) => {
            const before = unknownNames(editor.state).length;
            const script = splitScenes(
                editor.schema,
                slice.content.content,
                scriptState(editor.state).speakers,
            );

            if (script) {
                setPasted({ ...script, slice });
            } else {
                // The editor puts the text in after this.
                setTimeout(() => askAfterPasting(before));
            }

            return script !== null;
        };
    });

    const split = async ({ before, scenes }: PastedScript) => {
        setIsAsking(true);

        const isEmpty = !/\S/.test(editor.state.doc.textContent);
        const here = scenes.find(
            ({ number }) =>
                isEmpty &&
                number.toLowerCase() === scene.number.trim().toLowerCase(),
        );
        const isSameTitle =
            !here?.title || speakerKey(here.title) === speakerKey(scene.title);
        const mine: Node[] = [
            ...before,
            ...(here && !isSameTitle
                ? [
                      editor.schema.nodes.block.create(
                          { type: 'heading' },
                          editor.schema.text(here.heading),
                      ),
                  ]
                : []),
            ...(here?.source ?? []),
        ];
        const others = scenes.filter((each) => each !== here);

        try {
            if (others.length > 0) {
                await postJson(
                    importMethod.url({ production, scene: sceneId }),
                    {
                        client: uid(),
                        scenes: others.map(
                            ({ number, title, heading, blocks }) => ({
                                number,
                                title,
                                heading,
                                blocks,
                            }),
                        ),
                    },
                );
            }

            if (mine.length > 0 && isEmpty) {
                // Not behind the empty paragraph a new scene opens with.
                const { tr, doc } = editor.state;
                editor.view.dispatch(
                    tr
                        .replaceWith(0, doc.content.size, mine)
                        .setMeta('paste', true),
                );
            } else if (mine.length > 0) {
                insertPasted(new Slice(Fragment.from(mine), 0, 0));
            }

            setPasted(null);
            router.reload({ only: ['runningOrder'] });
            toast.success(
                scenes.length === 1
                    ? t('import.done_one')
                    : t('import.done', { count: scenes.length }),
            );
            await listUnknown(false);
        } catch (error) {
            report(error);
        } finally {
            setIsAsking(false);
        }
    };

    /** The words are marked first; what the question is comes in the panel. */
    const ask = () => {
        const id = uid();
        run(
            addAnnotation(
                {
                    kind: 'question',
                    subjects: [],
                    direction: null,
                    note: null,
                },
                id,
            ),
        );
        const question = questionsIn(editor.state.doc).find(
            (each) => each.id === id,
        );

        // Someone else may be working in the paragraph.
        if (question) {
            onComment(targetOf(question));
        }
    };

    const mark = (kind: AnnotationKind) => {
        const attrs = state.toolbar.marked[kind];

        if (kind === 'question') {
            if (attrs) {
                onQuestion(attrs.id);
            } else {
                ask();
            }
        } else {
            setDraft({
                kind,
                attrs,
                text: attrs
                    ? markedText(editor.state, attrs.id)
                    : selectedText(editor.state).text,
            });
        }
    };

    const saveMark = (details: Parameters<typeof changeAnnotation>[1]) => {
        if (!draft) {
            return;
        }

        run(
            draft.attrs
                ? changeAnnotation(draft.attrs.id, details)
                : addAnnotation({
                      kind: draft.kind,
                      subjects: [],
                      direction: null,
                      note: null,
                      ...details,
                  }),
        );
        setDraft(null);
    };

    const saveProp = async (prop: number | string) => {
        if (typeof prop === 'number') {
            saveMark({ subjects: [prop] });

            return;
        }

        try {
            const answer = await postJson<{ id: number; subjects: Subjects }>(
                storeProp.url(production),
                { name: prop },
            );
            setSubjects(answer.subjects);
            saveMark({ subjects: [answer.id] });
        } catch (error) {
            report(error);
        }
    };

    const comment = () => {
        const { node, pos } = currentBlock(editor.state);
        const { from, to, text } = selectedText(editor.state);
        const isInside = text !== '' && from > pos && to < pos + node.nodeSize;

        onComment({
            block_uid: attrsOf(node).uid ?? '',
            quote: isInside ? text : null,
            quote_start: isInside ? from - pos - 1 : null,
            mark_id: null,
        });
    };

    return {
        status,
        summary,
        order: state.order,
        questions: state.questions,
        removeMark: (id) => run(changeAnnotation(id, null)),
        showBlock: (uid) => {
            const block = findBlock(editor.state.doc, uid);
            const element = block && editor.view.nodeDOM(block.pos);

            if (element instanceof HTMLElement) {
                element.scrollIntoView({ block: 'center' });
            }
        },
        focusText,
        editItems: [
            {
                label: t('editor.undo'),
                disabled: !state.toolbar.canUndo,
                toText: true,
                onSelect: () => run(undo),
            },
            {
                label: t('editor.redo'),
                disabled: !state.toolbar.canRedo,
                toText: true,
                onSelect: () => run(redo),
            },
            {
                label: t('editor.minor_change'),
                isCurrent: state.isMinor,
                toText: true,
                onSelect: () => run(toggleMinor),
            },
            {
                label: t('speakers.title'),
                onSelect: () => void listUnknown(true),
            },
        ],
        insertItems: (['direction', 'heading'] as const).map((type) => ({
            label: t(`block_type.${type}`),
            toText: true,
            onSelect: () => run(addParagraph(type)),
        })),
        toolbar: (
            <Toolbar
                state={state.toolbar}
                speakers={state.speakers}
                parts={parts}
                generations={generations}
                canEdit={canEdit}
                kinds={kinds}
                run={run}
                onMark={mark}
                onComment={comment}
                focusText={focusText}
            />
        ),
        content: (
            <>
                <EditorContent editor={editor} />
                <AnnotationDialog
                    draft={draft}
                    speakers={state.speakers}
                    subjects={subjects}
                    onSave={saveMark}
                    onSaveProp={(prop) => void saveProp(prop)}
                    onRemove={() => saveMark(null)}
                    onClose={() => {
                        setDraft(null);
                        focusText();
                    }}
                />
                <ImportDialog
                    script={pasted}
                    isBusy={isAsking}
                    onSplit={() => pasted && void split(pasted)}
                    onKeep={() => {
                        const before = unknownNames(editor.state).length;
                        insertPasted(pasted!.slice);
                        setPasted(null);
                        askAfterPasting(before);
                    }}
                    onClose={() => setPasted(null)}
                />
                <UnknownSpeakersDialog
                    names={unknown}
                    speakers={state.speakers}
                    isBusy={isAsking}
                    onSave={(choices) => void assignAll(choices)}
                    onClose={() => setUnknown(null)}
                />
                {canEdit &&
                    state.unknown &&
                    createPortal(
                        <UnknownSpeaker
                            key={state.unknown.uid}
                            name={state.unknown.speaker}
                            speakers={state.speakers}
                            disabled={isAsking}
                            onAssign={(id) =>
                                void assign(state.unknown!.speaker, id)
                            }
                            onPlain={() => run(makePlain(state.unknown!.uid))}
                            focusText={focusText}
                        />,
                        asker,
                    )}
            </>
        ),
    };
}

function ordered({ order, blocks }: SceneText) {
    const byUid = new Map(blocks.map((block) => [block.uid, block]));

    return order.flatMap((uid) => byUid.get(uid) ?? []);
}

/** All words under one mark. */
function markedText(state: EditorState, id: string): string {
    return state.doc.children
        .flatMap((block) =>
            block.children.filter((node) =>
                node.marks.some(({ attrs }) => attrs.id === id),
            ),
        )
        .map((node) => node.text)
        .join('');
}

function read(state: EditorState) {
    const attrs = attrsOf(currentBlock(state).node);
    const script = scriptState(state);

    return {
        speakers: script.speakers,
        unknown: unknownSpeaker(state),
        isMinor: attrs.minor,
        order: state.doc.children.map((node) => attrsOf(node).uid ?? ''),
        questions: questionsIn(state.doc),
        toolbar: {
            type: attrs.type,
            characterId: attrs.characterId,
            generationId: attrs.generationId,
            speaker: attrs.speaker,
            partId: attrs.partId,
            marked: Object.fromEntries(
                annotationsAt(state)
                    .filter(({ id }) => !script.closed.includes(id))
                    .reverse()
                    .map((mark) => [mark.kind, mark]),
            ),
            hasSelection: selectedText(state).text !== '',
            canUndo: undoDepth(state) > 0,
            canRedo: redoDepth(state) > 0,
            isBold: isMarkActive(state, 'bold'),
            isUnderlined: isMarkActive(state, 'underline'),
            isDirection:
                attrs.type === 'direction' || isMarkActive(state, 'direction'),
        },
    };
}
