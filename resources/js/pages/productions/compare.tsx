import { Head, router, usePage } from '@inertiajs/react';
import Field from '@/components/field';
import PageHeader from '@/components/page-header';
import { Select } from '@/components/ui/input';
import type { BlockType } from '@/editor/schema';
import { difference } from '@/lib/difference';
import { t } from '@/lib/i18n';
import { sceneLabel } from '@/lib/print';
import { cn } from '@/lib/utils';
import { compare } from '@/routes/productions/revisions';
import type { SceneRef } from '@/types';

type Line = { type: BlockType; speaker: string | null; text: string };

type Row = {
    kind: 'same' | 'changed' | 'added' | 'removed';
    was: Line | null;
    now: Line | null;
};

type Props = {
    /** Newest first. */
    numbers: number[];
    from: number;
    /** Null is the script of now. */
    to: number | null;
    sceneId: number | null;
    scenes: (SceneRef & { changes: number })[];
    rows: Row[];
};

export default function Compare({
    numbers,
    from,
    to,
    sceneId,
    scenes,
    rows,
}: Props) {
    const production = usePage().props.currentProduction;

    if (!production) {
        return null;
    }

    const visit = (choice: { from?: string; to?: string; scene?: string }) => {
        const query = {
            from: String(from),
            to: to === null ? '' : String(to),
            scene: String(sceneId ?? ''),
            ...choice,
        };

        router.visit(
            compare(production.slug, {
                query: Object.fromEntries(
                    Object.entries(query).filter(([, value]) => value !== ''),
                ),
            }),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };
    const name = (number: number | null) =>
        number === null ? t('revision.now') : t('revision.number', { number });

    return (
        <>
            <Head title={t('revision.compare')} />
            <PageHeader
                title={t('revision.compare')}
                subtitle={production.name}
            />
            <div className="grid gap-4 sm:grid-cols-3">
                <Field name="from" label={t('revision.from')}>
                    <Select
                        id="from"
                        value={from}
                        onChange={({ target }) => visit({ from: target.value })}
                    >
                        {numbers.map((number) => (
                            <option key={number} value={number}>
                                {name(number)}
                            </option>
                        ))}
                    </Select>
                </Field>
                <Field name="to" label={t('revision.to')}>
                    <Select
                        id="to"
                        value={to ?? ''}
                        onChange={({ target }) => visit({ to: target.value })}
                    >
                        <option value="">{name(null)}</option>
                        {numbers.map((number) => (
                            <option key={number} value={number}>
                                {name(number)}
                            </option>
                        ))}
                    </Select>
                </Field>
                <Field name="scene" label={t('print.which')}>
                    <Select
                        id="scene"
                        value={sceneId ?? ''}
                        onChange={({ target }) =>
                            visit({ scene: target.value })
                        }
                    >
                        {scenes.map((scene) => (
                            <option key={scene.id} value={scene.id}>
                                {`${sceneLabel(scene)} (${scene.changes})`}
                            </option>
                        ))}
                    </Select>
                </Field>
            </div>
            {rows.every(({ kind }) => kind === 'same') && (
                <p className="text-muted">{t('revision.no_changes')}</p>
            )}
            {rows.length > 0 && (
                <table className="w-full table-fixed rounded-lg border bg-surface text-left">
                    <thead>
                        <tr>
                            {[from, to].map((number, index) => (
                                <th
                                    key={index}
                                    scope="col"
                                    className="border-b-1 border-soft p-3 font-semibold"
                                >
                                    {name(number)}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {rows.map((row, index) => (
                            <CompareRow key={index} {...row} />
                        ))}
                    </tbody>
                </table>
            )}
        </>
    );
}

function CompareRow({ kind, was, now }: Row) {
    const [start, before, after, end] =
        kind === 'changed' && was && now
            ? difference(was.text, now.text)
            : [was?.text ?? now?.text ?? '', '', '', ''];

    return (
        <tr className={cn('align-top', kind === 'same' && 'text-muted')}>
            {[
                { line: was, part: before, Tag: 'del' as const },
                { line: now, part: after, Tag: 'ins' as const },
            ].map(({ line, part, Tag }, index) => (
                <td key={index} className="p-3 break-words">
                    {line && (
                        <>
                            {kind !== 'same' &&
                                (index === 1 || kind === 'removed') && (
                                    <span className="mr-2 rounded-sm border px-2 text-caption">
                                        {t(`revision.kind.${kind}`)}
                                    </span>
                                )}
                            {line.speaker && <strong>{line.speaker}: </strong>}
                            <span
                                className={cn(
                                    'whitespace-pre-line',
                                    line.type === 'direction' && 'italic',
                                )}
                            >
                                {kind === 'added' || kind === 'removed' ? (
                                    <Tag className="bg-tint decoration-2">
                                        {line.text}
                                    </Tag>
                                ) : (
                                    <>
                                        {start}
                                        {part && (
                                            <Tag className="bg-tint decoration-2">
                                                {part}
                                            </Tag>
                                        )}
                                        {end}
                                    </>
                                )}
                            </span>
                        </>
                    )}
                </td>
            ))}
        </tr>
    );
}
