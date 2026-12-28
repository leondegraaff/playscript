import { router, usePage } from '@inertiajs/react';
import { Play, Square } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import AudioPage from '@/components/audio-page';
import ConfirmDialog from '@/components/confirm-dialog';
import Field from '@/components/field';
import Pill from '@/components/pill';
import PlayerFilter from '@/components/player-filter';
import ProgressBar from '@/components/progress-bar';
import { Button } from '@/components/ui/button';
import { Input, Select } from '@/components/ui/input';
import { useSound } from '@/hooks/use-sound';
import { t } from '@/lib/i18n';
import { clock, totalOf } from '@/lib/recording';
import { cn } from '@/lib/utils';
import { index, remind, review } from '@/routes/productions/audio';
import { audio } from '@/routes/productions/recording';
import type { ChosenPlayer, RecordingPlayer, ReviewLine } from '@/types';

const failed = () => {
    toast.error(t('common.something_went_wrong'));
};

export default function AudioRecordings({
    revision,
    groups,
    players,
    toRemind,
    chosen,
}: {
    revision: number | null;
    groups: { key: string; label: string }[];
    players: RecordingPlayer[];
    /** How many players a reminder would reach. */
    toRemind: number;
    chosen: ChosenPlayer | null;
}) {
    const slug = usePage().props.currentProduction?.slug;

    if (slug === undefined) {
        return null;
    }

    const choose = (member: number, scene?: number) =>
        router.get(
            index.url(slug, { query: { member, scene } }),
            {},
            {
                only: ['chosen', 'players', 'toRemind'],
                preserveScroll: true,
                preserveState: true,
                replace: true,
            },
        );

    return (
        <AudioPage
            title={t('audio.title')}
            subtitle={
                revision === null
                    ? null
                    : t('audio.revision', { number: revision })
            }
            actions={
                toRemind > 0 && (
                    <ConfirmDialog
                        title={t('audio.remind')}
                        description={
                            toRemind === 1
                                ? t('audio.remind_one')
                                : t('audio.remind_many', { count: toRemind })
                        }
                        confirmLabel={t('audio.send')}
                        confirmVariant="default"
                        onConfirm={() =>
                            router.post(
                                remind(slug),
                                {},
                                { preserveScroll: true, onError: failed },
                            )
                        }
                    >
                        <Button variant="outline">{t('audio.remind')}</Button>
                    </ConfirmDialog>
                )
            }
        >
            <PlayerFilter groups={groups} players={players}>
                {(shown) => {
                    const player = shown.find(
                        ({ id }) => id === chosen?.member_id,
                    );

                    return (
                        <div
                            className={cn(
                                'grid min-w-0 items-start gap-4',
                                player && 'xl:grid-cols-[minmax(0,1fr)_24rem]',
                            )}
                        >
                            <Players
                                players={shown}
                                chosenId={player?.id}
                                onChoose={choose}
                            />
                            {chosen && player && (
                                <Recordings
                                    key={`${player.id} ${chosen.scene_id}`}
                                    slug={slug}
                                    player={player}
                                    chosen={chosen}
                                    onScene={(scene) =>
                                        choose(player.id, scene)
                                    }
                                />
                            )}
                        </div>
                    );
                }}
            </PlayerFilter>
        </AudioPage>
    );
}

function Again({ count }: { count: number }) {
    return (
        count > 0 && (
            <Pill tone="outline">{t('recording.again', { count })}</Pill>
        )
    );
}

function Rejected({ count }: { count: number }) {
    return (
        count > 0 && (
            <Pill tone="negative">{t('recording.rejected', { count })}</Pill>
        )
    );
}

function Players({
    players,
    chosenId,
    onChoose,
}: {
    players: RecordingPlayer[];
    chosenId?: number;
    onChoose: (id: number) => void;
}) {
    return (
        <div className="min-w-0 overflow-x-auto rounded-lg border bg-surface">
            <table className="w-full text-left">
                <thead>
                    <tr className="border-b-1 border-soft text-caption text-muted">
                        {[
                            { label: t('audio.player') },
                            { label: t('audio.recorded') },
                            { label: t('audio.after_revision'), isWide: true },
                            { label: t('audio.rejected'), isWide: true },
                        ].map(({ label, isWide }) => (
                            <th
                                key={label}
                                scope="col"
                                className={cn(
                                    'px-4 py-3 whitespace-nowrap max-md:px-3',
                                    isWide && 'max-md:hidden',
                                )}
                            >
                                {label}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y-1 divide-soft">
                    {players.map(({ id, name, roles, counts }) => (
                        <tr
                            key={id}
                            className={cn(id === chosenId && 'bg-tint')}
                        >
                            <th scope="row" className="font-normal">
                                <button
                                    type="button"
                                    aria-pressed={id === chosenId}
                                    className="min-h-12 w-full px-4 py-2 text-left -outline-offset-2 hover:underline max-md:px-3"
                                    onClick={() => onChoose(id)}
                                >
                                    <strong className="font-semibold">
                                        {name}
                                    </strong>
                                    <span className="block text-small text-muted">
                                        {roles.join(', ')}
                                    </span>
                                </button>
                            </th>
                            <td className="px-4 max-md:px-3">
                                <span className="flex items-center gap-3 max-md:py-2">
                                    <span className="flex w-24 max-md:hidden">
                                        <ProgressBar
                                            value={counts.done}
                                            total={totalOf(counts)}
                                        />
                                    </span>
                                    <span className="whitespace-nowrap">
                                        {t('audio.progress', {
                                            count: counts.done,
                                            total: totalOf(counts),
                                        })}
                                    </span>
                                </span>
                                <span className="flex flex-wrap gap-1 pb-2 empty:hidden md:hidden">
                                    <Again count={counts.again} />
                                    <Rejected count={counts.rejected} />
                                </span>
                            </td>
                            <td className="px-4 max-md:hidden">
                                <Again count={counts.again} />
                            </td>
                            <td className="px-4 max-md:hidden">
                                <Rejected count={counts.rejected} />
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

function Recordings({
    slug,
    player,
    chosen,
    onScene,
}: {
    slug: string;
    player: RecordingPlayer;
    chosen: ChosenPlayer;
    onScene: (id: number) => void;
}) {
    const panel = useRef<HTMLElement>(null);
    const sound = useSound(failed);
    const [playing, setPlaying] = useState<number | null>(null);
    const [noting, setNoting] = useState<number | null>(null);

    // Under the list on a small screen.
    useEffect(() => {
        panel.current?.scrollIntoView({ block: 'nearest' });
    }, []);

    return (
        <section
            ref={panel}
            aria-label={player.name}
            className="grid min-w-0 scroll-my-24 gap-3 rounded-lg border bg-surface p-4"
        >
            <header>
                <h2 className="text-lg font-bold break-words">{player.name}</h2>
                <p className="text-small text-muted">
                    {player.roles.join(', ')}
                </p>
            </header>
            {chosen.scene_id === null ? (
                <p className="text-muted">{t('audio.no_lines')}</p>
            ) : (
                <Select
                    aria-label={t('audio.scene')}
                    value={chosen.scene_id}
                    onChange={(event) => onScene(Number(event.target.value))}
                >
                    {chosen.scenes.map(({ id, number, title }) => (
                        <option key={id} value={id}>
                            {`${t('common.scene', { number })} · ${title}`}
                        </option>
                    ))}
                </Select>
            )}
            {chosen.scene_id !== null && chosen.lines.length === 0 && (
                <p className="text-muted">{t('audio.no_recordings')}</p>
            )}
            <ul className="divide-y-1 divide-soft">
                {chosen.lines.map((line) => {
                    const { id, tag } = line.recording;
                    const isPlaying = sound.isPlaying && playing === id;

                    return (
                        <li key={id} className="grid gap-2 py-3">
                            <div className="flex items-start gap-3">
                                <Button
                                    variant="chosen"
                                    size="icon"
                                    className="rounded-full"
                                    disabled={tag === null}
                                    aria-label={t(
                                        isPlaying ? 'audio.stop' : 'audio.play',
                                        { text: line.text },
                                    )}
                                    onClick={() => {
                                        if (isPlaying) {
                                            sound.stop();
                                        } else {
                                            setPlaying(id);
                                            sound.play(
                                                audio.url(
                                                    {
                                                        production: slug,
                                                        recording: id,
                                                    },
                                                    { query: { v: tag } },
                                                ),
                                            );
                                        }
                                    }}
                                >
                                    {isPlaying ? (
                                        <Square aria-hidden="true" />
                                    ) : (
                                        <Play aria-hidden="true" />
                                    )}
                                </Button>
                                <p className="min-w-0 flex-1 pt-2.5 break-words">
                                    {line.text}
                                </p>
                            </div>
                            <Review
                                key={`${line.recording.status} ${line.recording.director_note}`}
                                slug={slug}
                                name={player.name}
                                line={line}
                                isNoting={noting === id}
                                onNote={(isOpen) =>
                                    setNoting(isOpen ? id : null)
                                }
                            />
                        </li>
                    );
                })}
            </ul>
        </section>
    );
}

function State({ line: { recording, changed_in } }: { line: ReviewLine }) {
    switch (recording.status) {
        case 'ok':
            return <Pill tone="positive">{t('audio.good')}</Pill>;
        case 'rejected':
            return <Pill tone="negative">{t('audio.rejected')}</Pill>;
        case 'failed':
            return <Pill tone="negative">{t('audio.failed')}</Pill>;
        case 'processing':
            return <Pill tone="quiet">{t('audio.processing')}</Pill>;
        case 'stale':
            return (
                <Pill tone="outline">
                    {changed_in === null
                        ? t('audio.again')
                        : t('audio.again_after', { number: changed_in })}
                </Pill>
            );
    }
}

/** How it stands, and what the director makes of it. */
function Review({
    slug,
    name,
    line,
    isNoting,
    onNote,
}: {
    slug: string;
    name: string;
    line: ReviewLine;
    isNoting: boolean;
    onNote: (isOpen: boolean) => void;
}) {
    const { id, status, tag, duration_ms, director_note } = line.recording;
    const [note, setNote] = useState(director_note ?? '');
    const [error, setError] = useState<string>();
    const [isSaving, setIsSaving] = useState(false);

    const save = (approved: boolean) =>
        router.put(
            review({ production: slug, recording: id }),
            { approved, note: approved ? null : note, tag },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setIsSaving(true),
                onFinish: () => setIsSaving(false),
                onSuccess: () => onNote(false),
                onError: (errors) => {
                    setError(errors.note);

                    if (!errors.note) {
                        toast.error(
                            errors.tag ?? t('common.something_went_wrong'),
                        );
                        router.reload();
                    }
                },
            },
        );

    return (
        <div className="grid gap-2 pl-14">
            <div className="flex min-h-11 flex-wrap items-center gap-x-3 gap-y-1">
                {duration_ms !== null && (
                    <span className="text-small text-muted">
                        {clock(duration_ms)}
                    </span>
                )}
                <State line={line} />
                {status === 'ok' && !isNoting && (
                    <Button
                        variant="ghost"
                        className="ml-auto underline"
                        onClick={() => onNote(true)}
                    >
                        {t('audio.reject')}
                    </Button>
                )}
            </div>
            {status === 'rejected' && !isNoting && (
                <>
                    <p className="text-small break-words">{director_note}</p>
                    <div className="flex flex-wrap gap-2">
                        <Button
                            variant="outline"
                            disabled={isSaving}
                            onClick={() => save(true)}
                        >
                            {t('audio.approve')}
                        </Button>
                        <Button variant="ghost" onClick={() => onNote(true)}>
                            {t('audio.change_note')}
                        </Button>
                    </div>
                </>
            )}
            {isNoting && (status === 'ok' || status === 'rejected') && (
                <form
                    className="grid gap-3"
                    onSubmit={(event) => {
                        event.preventDefault();
                        save(false);
                    }}
                >
                    <Field
                        name="note"
                        label={t('audio.note_for', { name })}
                        error={error}
                    >
                        <Input
                            id="note"
                            name="note"
                            maxLength={255}
                            required
                            autoFocus
                            value={note}
                            onChange={(event) => setNote(event.target.value)}
                        />
                    </Field>
                    <div className="flex flex-wrap gap-2">
                        <Button disabled={isSaving}>
                            {status === 'ok'
                                ? t('audio.ask_again')
                                : t('common.save')}
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => {
                                setNote(director_note ?? '');
                                setError(undefined);
                                onNote(false);
                            }}
                        >
                            {t('common.cancel')}
                        </Button>
                    </div>
                </form>
            )}
        </div>
    );
}
