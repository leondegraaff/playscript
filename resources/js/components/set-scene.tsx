import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import Photo from '@/components/photo';
import SavedInput from '@/components/saved-input';
import SidePanel from '@/components/side-panel';
import { duration, seconds } from '@/lib/duration';
import { t } from '@/lib/i18n';
import * as setRoutes from '@/routes/productions/set';
import type { Changeover, SetElement, SetScene } from '@/types';

const options = {
    preserveScroll: true,
    preserveState: true,
    onError: (errors: Record<string, string>) =>
        toast.error(
            Object.values(errors)[0] ?? t('common.something_went_wrong'),
        ),
};

/** The states an element had in any scene, to choose from. */
export function knownStates(scenes: SetScene[]): Map<number, string[]> {
    const known = new Map<number, Set<string>>();

    for (const { states } of scenes) {
        for (const [id, state] of Object.entries(states)) {
            const key = Number(id);
            known.set(key, (known.get(key) ?? new Set()).add(state!.state));
        }
    }

    return new Map([...known].map(([id, states]) => [id, [...states]]));
}

/** How the stage stands in one scene, and what has to move for it. */
export default function SetScenePanel({
    production,
    scene,
    changeover,
    elements,
    known,
    canEdit,
    onClose,
}: {
    production: string;
    scene: SetScene;
    /** From the scene before; the first one has none. */
    changeover?: Changeover;
    elements: SetElement[];
    known: Map<number, string[]>;
    canEdit: boolean;
    onClose: () => void;
}) {
    const place = { production, scene: scene.id };
    const title = t('editor.scene', {
        number: scene.number,
        title: scene.title,
    });

    return (
        <SidePanel title={title} onClose={onClose} isWide>
            {(scene.photo || canEdit) && (
                <Photo
                    name={title}
                    url={setRoutes.photo.url(place)}
                    tag={scene.photo}
                    canEdit={canEdit}
                    className="w-60 max-w-full"
                />
            )}
            {elements.length > 0 && (
                <ul className="divide-y-1 divide-soft border-t-1 border-soft">
                    {elements.map(({ id, name }) => (
                        <State
                            key={id}
                            place={place}
                            title={`${title}, ${name}`}
                            id={id}
                            name={name}
                            row={scene.states[id]}
                            known={known.get(id)}
                            canEdit={canEdit}
                        />
                    ))}
                </ul>
            )}
            {changeover && <ChangeoverTable changeover={changeover} />}
        </SidePanel>
    );
}

function State({
    place,
    title,
    id,
    name,
    row,
    known,
    canEdit,
}: {
    place: { production: string; scene: number };
    title: string;
    id: number;
    name: string;
    row: SetScene['states'][number];
    known?: string[];
    canEdit: boolean;
}) {
    const own = row && !row.inherited ? row : null;

    const save = (
        change: Partial<{
            state: string;
            changed_by: string | null;
            change_seconds: number | null;
        }>,
    ) => {
        const next = {
            state: own?.state ?? '',
            changed_by: own?.changed_by ?? null,
            change_seconds: own?.change_seconds ?? null,
            ...change,
        };

        router.put(
            setRoutes.state(place),
            { set_element_id: id, ...next, state: next.state || null },
            options,
        );
    };

    return (
        <li className="grid grid-cols-[1fr_6rem] gap-2 py-3 sm:grid-cols-[1.5fr_1fr_6rem]">
            <span className="col-span-full font-semibold break-words">
                {name}
            </span>
            <div className="max-sm:col-span-full">
                <SavedInput
                    aria-label={`${title}: ${t('set.state')}`}
                    value={own?.state ?? ''}
                    placeholder={row?.state ?? t('set.state')}
                    suggestions={known}
                    disabled={!canEdit}
                    onSave={(state) => save({ state })}
                />
            </div>
            <SavedInput
                aria-label={`${title}: ${t('set.changed_by')}`}
                value={own?.changed_by ?? ''}
                placeholder={t('set.changed_by')}
                disabled={!canEdit || !own}
                onSave={(by) => save({ changed_by: by || null })}
            />
            <SavedInput
                aria-label={`${title}: ${t('set.duration')}`}
                value={
                    own?.change_seconds == null
                        ? ''
                        : duration(own.change_seconds)
                }
                placeholder={t('set.duration')}
                disabled={!canEdit || !own}
                onSave={(text) => {
                    const change_seconds = text === '' ? null : seconds(text);

                    if (text !== '' && change_seconds === null) {
                        toast.error(t('duration.invalid'));
                    } else {
                        save({ change_seconds });
                    }
                }}
            />
        </li>
    );
}

function ChangeoverTable({
    changeover: { from, to, music, changes, stays },
}: {
    changeover: Changeover;
}) {
    return (
        <section className="grid gap-2">
            <h3 className="font-bold">
                {t('set.changeover', { from: from.number, to: to.number })}
            </h3>
            {music.length > 0 && (
                <p className="text-muted">
                    {music
                        .map((title) => t('order.music', { title }))
                        .join(' · ')}
                </p>
            )}
            {changes.length === 0 ? (
                <p>{t('set.nothing_changes')}</p>
            ) : (
                <table className="w-full text-left">
                    <thead className="text-small text-muted">
                        <tr>
                            {(
                                [
                                    'set.element',
                                    'set.was',
                                    'set.becomes',
                                    'set.who',
                                ] as const
                            ).map((key) => (
                                <th
                                    key={key}
                                    scope="col"
                                    className="py-1 pr-3 font-normal"
                                >
                                    {t(key)}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody className="divide-y-1 divide-soft">
                        {changes.map((change) => (
                            <tr key={change.element_id}>
                                <th
                                    scope="row"
                                    className="py-2 pr-3 font-semibold break-words"
                                >
                                    {change.element}
                                </th>
                                <td className="pr-3">{change.was ?? '-'}</td>
                                <td className="pr-3">{change.becomes}</td>
                                <td>{change.by ?? t('set.crew')}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            )}
            {stays.length > 0 && (
                <p className="text-muted">
                    {t('set.stays', { names: stays.join(', ') })}
                </p>
            )}
        </section>
    );
}
