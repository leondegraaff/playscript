import CharacterFields from '@/components/character-fields';
import type { HangKind } from '@/components/idea-card';
import Field from '@/components/field';
import FormDialog from '@/components/form-dialog';
import PlanFields from '@/components/plan-fields';
import { Input, Select, Textarea } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { photo } from '@/routes/productions/ideas';
import { store as storeCharacter } from '@/routes/productions/characters';
import { store as storeUse } from '@/routes/productions/idea-uses';
import { store as storeScene } from '@/routes/productions/plan';
import { store as storeProp } from '@/routes/productions/props';
import type { Idea, IdeaThing } from '@/types';

const NOTE_LENGTH = 2000;

const makers = {
    scene: { title: t('order.add_scene'), store: storeScene },
    character: { title: t('characters.add'), store: storeCharacter },
    prop: { title: t('props.add'), store: storeProp },
};

/** Makes something from an idea. The idea itself stays as it is. */
export function MakeDialog({
    production,
    idea,
    kind,
    onClose,
}: {
    production: string;
    idea: Idea;
    kind: IdeaThing;
    onClose: () => void;
}) {
    const { title, store } = makers[kind];

    return (
        <FormDialog
            open
            onOpenChange={onClose}
            title={title}
            submitLabel={t('common.add')}
            form={store.form(production)}
            fields={(errors) => (
                <>
                    <input type="hidden" name="idea" value={idea.id} />
                    {kind === 'scene' && (
                        <PlanFields
                            summary={idea.text}
                            characters={[]}
                            errors={errors}
                        />
                    )}
                    {kind === 'character' && (
                        <>
                            <Quote idea={idea} />
                            <CharacterFields errors={errors} />
                        </>
                    )}
                    {kind === 'prop' && (
                        <PropFields
                            production={production}
                            idea={idea}
                            errors={errors}
                        />
                    )}
                </>
            )}
        />
    );
}

/** To read while filling in the rest. */
function Quote({ idea: { text, url } }: { idea: Idea }) {
    const words = [text, url].filter(Boolean).join('\n');

    return (
        words && (
            <blockquote
                aria-label={t('ideas.idea')}
                className="max-h-48 overflow-y-auto rounded-md bg-soft p-3 break-words whitespace-pre-line"
            >
                {words}
            </blockquote>
        )
    );
}

function PropFields({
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
            <Field name="name" label={t('field.name')} error={errors.name}>
                <Input id="name" name="name" maxLength={255} required />
            </Field>
            <Field name="note" label={t('work.note')} error={errors.note}>
                <Textarea
                    id="note"
                    name="note"
                    rows={4}
                    maxLength={NOTE_LENGTH}
                    defaultValue={[idea.text, idea.url]
                        .filter(Boolean)
                        .join('\n')
                        .slice(0, NOTE_LENGTH)}
                />
            </Field>
            {idea.photo && (
                <img
                    src={`${photo.url({ production, idea: idea.id })}?${idea.photo}`}
                    alt={t('ideas.photo')}
                    className="max-w-40 rounded-sm"
                />
            )}
        </>
    );
}

/** Hangs an idea on a scene or a character that is there already. */
export function HangDialog({
    production,
    idea,
    kind,
    things,
    onClose,
}: {
    production: string;
    idea: Idea;
    kind: HangKind;
    things: { id: number; name: string }[];
    onClose: () => void;
}) {
    const field = kind === 'hang_scene' ? 'scene' : 'character';

    return (
        <FormDialog
            open
            onOpenChange={onClose}
            title={t(`ideas.${kind}`)}
            form={storeUse.form({ production, idea: idea.id })}
            fields={(errors) => (
                <Field
                    name={field}
                    label={t(`ideas.${field}`)}
                    error={errors[field]}
                >
                    <Select id={field} name={field} required>
                        {things.map(({ id, name }) => (
                            <option key={id} value={id}>
                                {name}
                            </option>
                        ))}
                    </Select>
                </Field>
            )}
        />
    );
}
