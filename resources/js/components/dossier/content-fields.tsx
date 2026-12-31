import {
    ArrowDown,
    ArrowUp,
    GripVertical,
    Lock,
    LockOpen,
    Plus,
    Trash2,
    X,
} from 'lucide-react';
import { useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input, Textarea } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useReorder } from '@/hooks/use-reorder';
import { moved, splitTraits } from '@/lib/dossier';
import type { TranslationKey } from '@/lib/i18n';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type {
    DossierContent,
    DossierFact,
    DossierKind,
    DossierMoment,
} from '@/types';

const TEXT = 10000;
const SHORT = 280;

type Change = (change: Partial<DossierContent>) => void;
type Errors = Record<string, string>;

/** The fields of a part, as App\Support\PartContent wants them. */
export default function ContentFields({
    kind,
    heading,
    content,
    errors,
    onChange,
}: {
    kind: DossierKind;
    heading: string;
    content: DossierContent;
    errors: Errors;
    onChange: Change;
}) {
    const area = (
        field: 'text' | 'wants' | 'stops' | 'fears' | 'start' | 'end' | 'quote',
        label: string,
        { rows = 3, max = 1000 }: { rows?: number; max?: number } = {},
    ) => (
        <div className="grid min-w-0 gap-2">
            <Label htmlFor={`part-${field}`}>{label}</Label>
            <Textarea
                id={`part-${field}`}
                rows={rows}
                maxLength={max}
                value={content[field] ?? ''}
                onChange={({ target }) => onChange({ [field]: target.value })}
                className="field-sizing-content"
            />
            <InputError message={errors[`content.${field}`]} />
        </div>
    );

    switch (kind) {
        case 'intro':
            return (
                <>
                    {area('text', t('dossier.short'), { rows: 2, max: SHORT })}
                    <FactRows
                        facts={content.facts ?? []}
                        errors={errors}
                        onChange={(facts) => onChange({ facts })}
                    />
                </>
            );
        case 'traits':
            return (
                <>
                    <TraitFields
                        traits={content.traits ?? []}
                        error={firstOf(errors, 'content.traits')}
                        onChange={(traits) => onChange({ traits })}
                    />
                    {area('text', t('dossier.text'), { rows: 4, max: TEXT })}
                </>
            );
        case 'life':
            return (
                <MomentRows
                    moments={content.moments ?? []}
                    errors={errors}
                    onChange={(moments) => onChange({ moments })}
                />
            );
        case 'drive':
            return (
                <>
                    {area('wants', t('dossier.wants'))}
                    {area('stops', t('dossier.stops'))}
                    {area('fears', t('dossier.fears'))}
                </>
            );
        case 'arc':
            return (
                <div className="grid gap-4 md:grid-cols-2">
                    {area('start', t('dossier.start'))}
                    {area('end', t('dossier.end'))}
                </div>
            );
        case 'voice':
            return (
                <>
                    {area('quote', t('dossier.quote'), { rows: 1, max: 200 })}
                    {area('text', t('dossier.text'), { rows: 4, max: TEXT })}
                </>
            );
        default:
            return area(
                'text',
                kind === 'custom' ? t('dossier.text') : heading,
                { rows: 6, max: TEXT },
            );
    }
}

/** Of a list, the first row that is refused. */
const firstOf = (errors: Errors, field: string): string | undefined =>
    Object.entries(errors).find(([key]) => key.startsWith(field))?.[1];

/** Rows that move or go keep their own field, and so the cursor. */
function useRowKeys(count: number) {
    const next = useRef(count);
    const [keys, setKeys] = useState(() =>
        Array.from({ length: count }, (_, index) => index),
    );

    return {
        keys,
        add: () => setKeys([...keys, next.current++]),
        remove: (index: number) => setKeys(keys.filter((_, i) => i !== index)),
        move: (from: number, to: number) => setKeys(moved(keys, from, to)),
    };
}

function FactRows({
    facts,
    errors,
    onChange,
}: {
    facts: DossierFact[];
    errors: Errors;
    onChange: (facts: DossierFact[]) => void;
}) {
    const rows = useRowKeys(facts.length);
    const change = (index: number, part: Partial<DossierFact>) =>
        onChange(
            facts.map((fact, i) => (i === index ? { ...fact, ...part } : fact)),
        );
    const field = (index: number, name: keyof DossierFact) => {
        const label = t(name === 'name' ? 'dossier.fact' : 'dossier.value');

        return (
            <Input
                aria-label={`${label} ${index + 1}`}
                placeholder={label}
                maxLength={name === 'name' ? 40 : 100}
                value={facts[index][name] ?? ''}
                onChange={({ target }) =>
                    change(index, { [name]: target.value })
                }
            />
        );
    };

    return (
        <div className="grid gap-2">
            <ul className="grid gap-2">
                {facts.map((fact, index) => (
                    <li
                        key={rows.keys[index]}
                        className="grid grid-cols-[2fr_3fr_auto] gap-2"
                    >
                        {field(index, 'name')}
                        {field(index, 'value')}
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            aria-label={t('common.remove_name', {
                                name: fact.name || t('dossier.fact'),
                            })}
                            onClick={() => {
                                rows.remove(index);
                                onChange(facts.filter((_, i) => i !== index));
                            }}
                        >
                            <Trash2 aria-hidden="true" />
                        </Button>
                    </li>
                ))}
            </ul>
            <InputError message={firstOf(errors, 'content.facts')} />
            <Button
                type="button"
                variant="outline"
                className="justify-self-start"
                onClick={() => {
                    rows.add();
                    onChange([...facts, { name: null, value: null }]);
                }}
            >
                <Plus aria-hidden="true" />
                {t('dossier.add_fact')}
            </Button>
        </div>
    );
}

function TraitFields({
    traits,
    error,
    onChange,
}: {
    traits: string[];
    error: string | undefined;
    onChange: (traits: string[]) => void;
}) {
    const [text, setText] = useState('');
    // Also what was typed and not added yet, when the part is saved.
    const add = () => {
        if (text.trim()) {
            onChange([...new Set([...traits, ...splitTraits(text)])]);
        }

        setText('');
    };

    return (
        <div className="grid gap-2">
            <Label htmlFor="part-trait">{t('dossier.trait')}</Label>
            {traits.length > 0 && (
                <ul className="flex flex-wrap gap-2">
                    {traits.map((trait) => (
                        <li
                            key={trait}
                            className="flex min-h-11 max-w-full items-center rounded-md border bg-paper pl-3"
                        >
                            <span className="min-w-0 break-words">{trait}</span>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                aria-label={t('common.remove_name', {
                                    name: trait,
                                })}
                                onClick={() =>
                                    onChange(traits.filter((t) => t !== trait))
                                }
                            >
                                <X aria-hidden="true" />
                            </Button>
                        </li>
                    ))}
                </ul>
            )}
            <div className="flex gap-2">
                <Input
                    id="part-trait"
                    maxLength={60}
                    value={text}
                    onChange={({ target }) => setText(target.value)}
                    onBlur={add}
                    onKeyDown={(event) => {
                        if (
                            (event.key === 'Enter' || event.key === ',') &&
                            text.trim()
                        ) {
                            event.preventDefault();
                            add();
                        }
                    }}
                />
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    aria-label={t('dossier.add_trait')}
                    onClick={add}
                >
                    <Plus aria-hidden="true" />
                </Button>
            </div>
            <InputError message={error} />
        </div>
    );
}

function MomentRows({
    moments,
    errors,
    onChange,
}: {
    moments: DossierMoment[];
    errors: Errors;
    onChange: (moments: DossierMoment[]) => void;
}) {
    const rows = useRowKeys(moments.length);
    const move = (from: number, to: number) => {
        rows.move(from, to);
        onChange(moved(moments, from, to));
    };
    const drag = useReorder(move);
    const change = (index: number, part: Partial<DossierMoment>) =>
        onChange(
            moments.map((moment, i) =>
                i === index ? { ...moment, ...part } : moment,
            ),
        );
    const icon = (
        label: TranslationKey,
        Icon: typeof Lock,
        onClick: () => void,
        more: { disabled?: boolean; pressed?: boolean } = {},
    ) => (
        <Button
            type="button"
            variant={more.pressed ? 'chosen' : 'ghost'}
            size="icon"
            title={t(label)}
            aria-label={t(label)}
            aria-pressed={more.pressed}
            disabled={more.disabled}
            onClick={onClick}
        >
            <Icon aria-hidden="true" />
        </Button>
    );

    return (
        <div className="grid gap-3">
            <ol className="grid gap-3">
                {moments.map((moment, index) => (
                    <li
                        key={rows.keys[index]}
                        role="group"
                        aria-label={t('dossier.moment', { number: index + 1 })}
                        onDragOver={drag.handlers(index).onDragOver}
                        onDrop={drag.handlers(index).onDrop}
                        className={cn(
                            'grid gap-2 rounded-md border border-soft bg-paper p-2 sm:grid-cols-[9rem_1fr]',
                            moment.is_secret && 'border-dashed border-line',
                            drag.isDragged(index) && 'opacity-50',
                            drag.isTarget(index) &&
                                'outline-2 outline-green-bright',
                        )}
                    >
                        <Input
                            aria-label={t('dossier.when')}
                            placeholder={t('dossier.when')}
                            maxLength={60}
                            value={moment.when ?? ''}
                            onChange={({ target }) =>
                                change(index, { when: target.value })
                            }
                        />
                        <Textarea
                            aria-label={t('dossier.what')}
                            placeholder={t('dossier.what')}
                            rows={1}
                            maxLength={500}
                            value={moment.what ?? ''}
                            onChange={({ target }) =>
                                change(index, { what: target.value })
                            }
                            className="field-sizing-content"
                        />
                        <div className="flex items-center sm:col-span-2">
                            <span
                                draggable
                                onDragStart={drag.handlers(index).onDragStart}
                                onDragEnd={drag.handlers(index).onDragEnd}
                                className="hidden size-11 cursor-grab place-items-center text-muted pointer-fine:grid"
                            >
                                <GripVertical
                                    className="size-4"
                                    aria-hidden="true"
                                />
                            </span>
                            {icon(
                                'common.move_up',
                                ArrowUp,
                                () => move(index, index - 1),
                                { disabled: index === 0 },
                            )}
                            {icon(
                                'common.move_down',
                                ArrowDown,
                                () => move(index, index + 1),
                                { disabled: index === moments.length - 1 },
                            )}
                            <span className="ml-auto flex gap-1">
                                {icon(
                                    'dossier.hidden',
                                    moment.is_secret ? Lock : LockOpen,
                                    () =>
                                        change(index, {
                                            is_secret: !moment.is_secret,
                                        }),
                                    { pressed: Boolean(moment.is_secret) },
                                )}
                                {icon('common.remove', Trash2, () => {
                                    rows.remove(index);
                                    onChange(
                                        moments.filter((_, i) => i !== index),
                                    );
                                })}
                            </span>
                        </div>
                    </li>
                ))}
            </ol>
            <InputError message={firstOf(errors, 'content.moments')} />
            <Button
                type="button"
                variant="outline"
                className="justify-self-start"
                onClick={() => {
                    rows.add();
                    onChange([
                        ...moments,
                        { when: null, what: null, is_secret: false },
                    ]);
                }}
            >
                <Plus aria-hidden="true" />
                {t('dossier.add_moment')}
            </Button>
        </div>
    );
}
