import { Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Field from '@/components/field';
import PageHeader from '@/components/page-header';
import Panel from '@/components/panel';
import ShowDaySelect from '@/components/show-day-select';
import { Button } from '@/components/ui/button';
import { Select } from '@/components/ui/input';
import { Switch } from '@/components/ui/switch';
import { roleName } from '@/components/view-select';
import { t } from '@/lib/i18n';
import type { PrintDocument, PrintOptions } from '@/lib/print';
import {
    isAboutLooks,
    printDocuments,
    sceneDocuments,
    sceneLabel,
} from '@/lib/print';
import { today } from '@/lib/planning';
import type { CastRole } from '@/lib/views';
import { pdf, show } from '@/routes/productions/print';
import type { SceneRef, ShowDay, WorkOwner } from '@/types';

type Props = {
    scenes: SceneRef[];
    roles: CastRole[];
    revisions: number[];
    players: WorkOwner[];
    /** The evenings with an order for the make-up. */
    days: ShowDay[];
    characters: { id: number; name: string }[];
    /** For whoever writes. */
    has_plan: boolean;
};

export default function PrintPage(props: Props) {
    const production = usePage().props.currentProduction;
    const documents = printDocuments.filter(
        (document) => document !== 'scene-plan' || props.has_plan,
    );

    return production ? (
        <>
            <Head title={t('print.title')} />
            <PageHeader title={t('print.title')} subtitle={production.name} />
            <div className="grid gap-4 md:grid-cols-2">
                {documents.map((document) => (
                    <DocumentCard
                        key={document}
                        production={production.slug}
                        document={document}
                        {...props}
                    />
                ))}
            </div>
        </>
    ) : null;
}

function DocumentCard({
    production,
    document,
    scenes,
    roles,
    revisions,
    players,
    days,
    characters,
    has_plan: canWrite,
}: Props & { production: string; document: PrintDocument }) {
    const hasOwnRoles = roles.some(({ is_mine }) => is_mine);
    const [role, setRole] = useState(hasOwnRoles ? 'mine' : '');
    const [scene, setScene] = useState('');
    const [revision, setRevision] = useState('');
    const [player, setPlayer] = useState('');
    const [character, setCharacter] = useState('');
    const [isHidden, setIsHidden] = useState(false);
    const [event, setEvent] = useState<number | null>(
        (days.find(({ date }) => date >= today()) ?? days.at(-1))?.id ?? null,
    );
    const isLooks = isAboutLooks(document);
    const isScript = document === 'script';
    const query: PrintOptions = {
        ...(scene === 'whole' ? { whole: 1 } : scene ? { scene } : {}),
        ...(player ? { player } : {}),
        ...(character ? { character } : {}),
        ...(isHidden ? { hidden: 1 } : {}),
        ...(document === 'makeup' && event ? { event } : {}),
        ...(isScript && role ? { role } : {}),
        ...(isScript && revision ? { revision } : {}),
    };
    const place = { production, document };
    // After the last scene nothing changes over.
    const choices = document === 'changeovers' ? scenes.slice(0, -1) : scenes;

    return (
        <Panel title={t(`print.document.${document}`)}>
            {isScript && (
                <Field name="role" label={t('print.for')}>
                    <Select
                        id="role"
                        value={role}
                        onChange={({ target }) => setRole(target.value)}
                    >
                        <option value="">{t('print.nobody')}</option>
                        {hasOwnRoles && (
                            <option value="mine">{t('view.mine')}</option>
                        )}
                        {roles.map((each) => (
                            <option key={each.key} value={each.key}>
                                {roleName(each)}
                            </option>
                        ))}
                    </Select>
                </Field>
            )}
            {isScript && revisions.length > 0 && (
                <Field name="revision" label={t('print.version')}>
                    <Select
                        id="revision"
                        value={revision}
                        onChange={({ target }) => setRevision(target.value)}
                    >
                        <option value="">{t('revision.now')}</option>
                        {revisions.map((number) => (
                            <option key={number} value={number}>
                                {t('revision.number', { number })}
                            </option>
                        ))}
                    </Select>
                </Field>
            )}
            {isLooks &&
                document !== 'costume-changes' &&
                document !== 'makeup' &&
                players.length > 0 && (
                    <Field name={`player-${document}`} label={t('print.for')}>
                        <Select
                            id={`player-${document}`}
                            value={player}
                            onChange={({ target }) => setPlayer(target.value)}
                        >
                            <option value="">{t('print.everyone')}</option>
                            {players.map(({ id, display_name }) => (
                                <option key={id} value={id}>
                                    {display_name}
                                </option>
                            ))}
                        </Select>
                    </Field>
                )}
            {document === 'makeup' && event !== null && (
                <ShowDaySelect days={days} value={event} onChange={setEvent} />
            )}
            {document === 'dossier' && (
                <>
                    <Field name="character" label={t('print.whom')}>
                        <Select
                            id="character"
                            value={character}
                            onChange={({ target }) =>
                                setCharacter(target.value)
                            }
                        >
                            <option value="">
                                {t('print.all_characters')}
                            </option>
                            {characters.map(({ id, name }) => (
                                <option key={id} value={id}>
                                    {name}
                                </option>
                            ))}
                        </Select>
                    </Field>
                    {canWrite && (
                        <div className="flex items-center justify-between gap-3">
                            <span aria-hidden="true">
                                {t('print.with_hidden')}
                            </span>
                            <Switch
                                checked={isHidden}
                                onCheckedChange={setIsHidden}
                                label={t('print.with_hidden')}
                            />
                        </div>
                    )}
                </>
            )}
            {(document === 'script' || sceneDocuments.includes(document)) && (
                <Field name={`scene-${document}`} label={t('print.which')}>
                    <Select
                        id={`scene-${document}`}
                        value={scene}
                        onChange={({ target }) => setScene(target.value)}
                    >
                        <option value="">
                            {t(
                                isScript && role
                                    ? 'print.own_scenes'
                                    : 'print.all',
                            )}
                        </option>
                        {isScript && role && (
                            <option value="whole">{t('print.whole')}</option>
                        )}
                        {choices.map((each) => (
                            <option key={each.id} value={each.id}>
                                {document === 'changeovers'
                                    ? t('print.after', { number: each.number })
                                    : sceneLabel(each)}
                            </option>
                        ))}
                    </Select>
                </Field>
            )}
            <div className="mt-auto flex flex-wrap gap-2">
                <Button asChild variant="outline">
                    <a href={show.url(place, { query })}>{t('print.view')}</a>
                </Button>
                <Button asChild variant="outline">
                    <a href={pdf.url(place, { query })}>{t('print.pdf')}</a>
                </Button>
            </div>
        </Panel>
    );
}
