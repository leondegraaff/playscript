import type { ReactNode } from 'react';
import { useState } from 'react';
import type { AnnotationAttrs } from './annotations';
import { guessDirection, speakersIn } from './annotations';
import type { Speaker } from './speakers';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input, Select } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import type { AnnotationKind, Subjects } from '@/types';

export type AnnotationDraft = {
    kind: AnnotationKind;
    text: string;
    /** Present when an existing mark is changed. */
    attrs?: AnnotationAttrs;
};

type Details = Pick<AnnotationAttrs, 'subjects' | 'direction' | 'note'>;

/** Asks what the marked words are about. */
export default function AnnotationDialog({
    draft,
    speakers,
    subjects,
    onSave,
    onSaveProp,
    onRemove,
    onClose,
}: {
    draft: AnnotationDraft | null;
    speakers: Speaker[];
    subjects: Subjects;
    onSave: (details: Details) => void;
    /** With the id of a prop, or the name of a new one. */
    onSaveProp: (prop: number | string) => void;
    onRemove: () => void;
    onClose: () => void;
}) {
    return (
        <Dialog open={draft !== null} onOpenChange={onClose}>
            {draft && (
                <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto">
                    <DialogTitle>{t(`annotation.${draft.kind}`)}</DialogTitle>
                    <DialogDescription className="line-clamp-3">
                        ‘{draft.text}’
                    </DialogDescription>
                    {draft.kind === 'prop' ? (
                        <PropChoice
                            draft={draft}
                            props={subjects.prop ?? []}
                            onChoose={onSaveProp}
                            remove={
                                <Remove draft={draft} onRemove={onRemove} />
                            }
                        />
                    ) : (
                        <DetailsForm
                            draft={draft}
                            speakers={speakers}
                            items={subjects[draft.kind] ?? []}
                            onSave={onSave}
                            remove={
                                <Remove draft={draft} onRemove={onRemove} />
                            }
                        />
                    )}
                </DialogContent>
            )}
        </Dialog>
    );
}

function Remove({
    draft,
    onRemove,
}: {
    draft: AnnotationDraft;
    onRemove: () => void;
}) {
    return (
        draft.attrs && (
            <Button type="button" variant="outline" onClick={onRemove}>
                {t('annotation.remove')}
            </Button>
        )
    );
}

function DetailsForm({
    draft: { kind, text, attrs },
    speakers,
    items,
    onSave,
    remove,
}: {
    draft: AnnotationDraft;
    speakers: Speaker[];
    items: { id: number; name: string }[];
    onSave: (details: Details) => void;
    remove: ReactNode;
}) {
    const isEntrance = kind === 'entrance';
    const [chosen, setChosen] = useState<number[]>(
        attrs?.subjects ?? (isEntrance ? speakersIn(text, speakers) : []),
    );
    const [direction, setDirection] = useState(
        attrs?.direction ?? guessDirection(text),
    );
    const [note, setNote] = useState(attrs?.note ?? '');

    return (
        <form
            className="grid gap-5"
            onSubmit={(event) => {
                event.preventDefault();
                onSave({
                    subjects: chosen,
                    direction: isEntrance ? direction : null,
                    note: note.trim() || null,
                });
            }}
        >
            {isEntrance && (
                <>
                    <fieldset className="flex gap-2">
                        <legend className="sr-only">
                            {t('annotation.entrance')}
                        </legend>
                        {(['on', 'off'] as const).map((value) => (
                            <label
                                key={value}
                                className="flex min-h-11 flex-1 cursor-pointer items-center gap-3 rounded-md border px-4 has-checked:border-green-bright has-checked:bg-tint has-focus-visible:outline-2"
                            >
                                <input
                                    type="radio"
                                    name="direction"
                                    checked={direction === value}
                                    onChange={() => setDirection(value)}
                                    className="accent-slate"
                                />
                                {t(`annotation.${value}`)}
                            </label>
                        ))}
                    </fieldset>
                    <fieldset>
                        <legend className="mb-2 font-semibold">
                            {t('characters.title')}
                        </legend>
                        <div className="grid max-h-64 grid-cols-2 overflow-y-auto">
                            {speakers.map(({ id, name }) => (
                                <label
                                    key={id}
                                    className="flex min-h-11 cursor-pointer items-center gap-3 px-1"
                                >
                                    <input
                                        type="checkbox"
                                        checked={chosen.includes(id)}
                                        onChange={({ target }) =>
                                            setChosen(
                                                target.checked
                                                    ? [...chosen, id]
                                                    : chosen.filter(
                                                          (other) =>
                                                              other !== id,
                                                      ),
                                            )
                                        }
                                        className="size-4 accent-slate"
                                    />
                                    <span className="min-w-0 break-words">
                                        {name}
                                    </span>
                                </label>
                            ))}
                        </div>
                    </fieldset>
                </>
            )}
            {!isEntrance && items.length > 0 && (
                <label className="grid gap-2 font-semibold">
                    {t(kind === 'set' ? 'set.element' : 'annotation.number')}
                    <Select
                        value={chosen[0] ?? ''}
                        onChange={({ target }) =>
                            setChosen(
                                target.value ? [Number(target.value)] : [],
                            )
                        }
                        className="font-normal"
                    >
                        <option value="">{t('editor.none')}</option>
                        {items.map(({ id, name }) => (
                            <option key={id} value={id}>
                                {name}
                            </option>
                        ))}
                    </Select>
                </label>
            )}
            {!isEntrance && (
                <label className="grid gap-2 font-semibold">
                    {t(kind === 'set' ? 'annotation.change' : 'annotation.cue')}
                    <Input
                        value={note}
                        maxLength={255}
                        placeholder={text.slice(0, 100)}
                        onChange={({ target }) => setNote(target.value)}
                        className="font-normal"
                    />
                </label>
            )}
            <div className="flex flex-wrap gap-2">
                <Button>{t(attrs ? 'common.save' : 'annotation.mark')}</Button>
                {remove}
            </div>
        </form>
    );
}

const words = (text: string) =>
    text
        .toLowerCase()
        .split(/[^\p{L}\p{N}]+/u)
        .filter((word) => word.length > 2 && word !== 'een');

function PropChoice({
    draft: { text, attrs },
    props,
    onChoose,
    remove,
}: {
    draft: AnnotationDraft;
    props: { id: number; name: string }[];
    onChoose: (prop: number | string) => void;
    remove: ReactNode;
}) {
    const current = props.find(({ id }) => id === attrs?.subjects[0]);
    const bare = text.replace(/^(een|de|het|zijn|haar)\s+/i, '').slice(0, 255);
    const [name, setName] = useState(
        current?.name ?? bare.charAt(0).toUpperCase() + bare.slice(1),
    );

    // The likely ones first: those that share a word with what is typed.
    const typed = words(name);
    const score = (prop: { name: string }) =>
        words(prop.name).filter((word) =>
            typed.some((other) => word.includes(other) || other.includes(word)),
        ).length;
    const choices = [...props].sort((a, b) => score(b) - score(a));
    const isKnown = props.some(
        (prop) => prop.name.toLowerCase() === name.trim().toLowerCase(),
    );

    return (
        <form
            className="grid gap-5"
            onSubmit={(event) => {
                event.preventDefault();
                onChoose(name.trim());
            }}
        >
            <label className="grid gap-2 font-semibold">
                {t('field.name')}
                <Input
                    value={name}
                    required
                    maxLength={255}
                    onChange={({ target }) => setName(target.value)}
                    className="font-normal"
                />
            </label>
            <div className="flex flex-wrap gap-2">
                <Button disabled={!name.trim()}>
                    {t(isKnown ? 'annotation.mark' : 'annotation.new_prop')}
                </Button>
                {remove}
            </div>
            {choices.length > 0 && (
                <div>
                    <h3 className="mb-1 font-semibold">
                        {t('annotation.existing_props')}
                    </h3>
                    <ul className="max-h-56 overflow-y-auto">
                        {choices.map(({ id, name }) => (
                            <li key={id}>
                                <button
                                    type="button"
                                    aria-current={id === current?.id}
                                    onClick={() => onChoose(id)}
                                    className="min-h-11 w-full rounded-sm px-3 text-left -outline-offset-2 hover:bg-soft aria-current:bg-tint"
                                >
                                    {name}
                                </button>
                            </li>
                        ))}
                    </ul>
                </div>
            )}
        </form>
    );
}
