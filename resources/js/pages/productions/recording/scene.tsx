import { Head, Link, router, usePage, usePoll } from '@inertiajs/react';
import { Mic, Play, Square } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import ConfirmDialog from '@/components/confirm-dialog';
import ProgressBar from '@/components/progress-bar';
import { Button } from '@/components/ui/button';
import { useAccountAppearance } from '@/hooks/use-appearance';
import { useRecorder } from '@/hooks/use-recorder';
import { useSound } from '@/hooks/use-sound';
import { t } from '@/lib/i18n';
import { bars, clock, nextOpen } from '@/lib/recording';
import { cn } from '@/lib/utils';
import {
    audio,
    consent,
    destroy,
    index as overview,
    store,
} from '@/routes/productions/recording';
import type { RecordingLine, SceneRef } from '@/types';

type Props = {
    scene: SceneRef;
    hasConsent: boolean;
    lines: RecordingLine[];
};

const BARS = 40;

const failed = () => {
    toast.error(t('common.something_went_wrong'));
};

export default function RecordScene({ scene, hasConsent, lines }: Props) {
    const production = usePage().props.currentProduction;
    useAccountAppearance();
    const [index, setIndex] = useState(() => {
        const first = lines.findIndex(({ group }) => group !== 'done');

        return Math.max(0, first);
    });
    // The text can lose lines while this is open.
    const line = lines[Math.min(index, lines.length - 1)];

    const isProcessing = lines.some(
        ({ recording }) => recording?.status === 'processing',
    );
    const { start: startPoll, stop: stopPoll } = usePoll(
        3000,
        { only: ['lines'] },
        { autoStart: false },
    );
    useEffect(() => {
        if (isProcessing) {
            startPoll();
        }

        return stopPoll;
    }, [isProcessing, startPoll, stopPoll]);

    if (!production || !line) {
        return null;
    }

    const position = lines.indexOf(line);

    return (
        <div className="flex min-h-svh flex-col">
            <Head title={t('recording.title')} />
            <header className="border-b bg-surface px-5 py-4">
                <div className="mx-auto flex max-w-xl flex-col gap-2.5">
                    <div className="flex items-center justify-between gap-3">
                        <div className="min-w-0">
                            <h1 className="font-serif text-lg font-semibold">
                                {t('recording.title')}
                            </h1>
                            <p className="truncate text-small text-muted">
                                {`${t('common.scene', { number: scene.number })} · ${scene.title} · ${line.role}`}
                            </p>
                        </div>
                        <Link
                            href={overview(production.slug)}
                            className="flex min-h-11 items-center underline"
                        >
                            {t('common.close')}
                        </Link>
                    </div>
                    <div className="flex items-center gap-3">
                        <p className="text-caption text-muted">
                            {t('recording.position', {
                                number: position + 1,
                                total: lines.length,
                            })}
                        </p>
                        <ProgressBar
                            value={position + 1}
                            total={lines.length}
                        />
                    </div>
                </div>
            </header>
            <main className="mx-auto flex w-full max-w-[38.5rem] flex-1 flex-col gap-3 px-5 pt-4 pb-[calc(1rem+env(safe-area-inset-bottom))]">
                {hasConsent ? (
                    <Recorder
                        key={line.id}
                        slug={production.slug}
                        sceneId={scene.id}
                        line={line}
                        onPrevious={
                            position > 0
                                ? () => setIndex(position - 1)
                                : undefined
                        }
                        onSkip={() =>
                            position + 1 < lines.length
                                ? setIndex(position + 1)
                                : router.visit(overview(production.slug))
                        }
                        onSaved={() => {
                            const next = nextOpen(lines, position);

                            if (next === null) {
                                router.visit(overview(production.slug));
                            } else {
                                setIndex(next);
                            }
                        }}
                    />
                ) : (
                    <Consent slug={production.slug} />
                )}
            </main>
        </div>
    );
}

function Consent({ slug }: { slug: string }) {
    return (
        <section className="flex flex-col items-start gap-4 rounded-lg border bg-surface p-5">
            <h2 className="text-lg font-bold">{t('recording.consent')}</h2>
            <ul className="grid gap-2">
                <li>{t('recording.consent_who')}</li>
                <li>{t('recording.consent_until')}</li>
                <li>{t('recording.consent_remove')}</li>
            </ul>
            <Button
                onClick={() =>
                    router.put(
                        consent(slug),
                        {},
                        { preserveState: true, onError: failed },
                    )
                }
            >
                {t('recording.consent_give')}
            </Button>
        </section>
    );
}

function Banner({
    title,
    children,
    isNegative = false,
}: {
    title: string;
    children?: ReactNode;
    isNegative?: boolean;
}) {
    return (
        <div
            className={cn(
                'rounded-sm px-3.5 py-2.5 text-small',
                isNegative
                    ? 'bg-negative-bg text-negative-fg'
                    : 'border-l-4 border-slate bg-surface',
            )}
        >
            <p className="font-bold">{title}</p>
            {children && <p className="break-words">{children}</p>}
        </div>
    );
}

/** What is the matter with the recording there is. */
function Trouble({ line: { recording, changed_in } }: { line: RecordingLine }) {
    switch (recording?.status) {
        case 'stale':
            return (
                <Banner
                    title={
                        changed_in === null
                            ? t('recording.changed')
                            : t('recording.changed_in', { number: changed_in })
                    }
                >
                    {t('recording.stale')}
                </Banner>
            );
        case 'rejected':
            return (
                <Banner title={t('recording.note')} isNegative>
                    {recording.director_note ?? t('recording.refused')}
                </Banner>
            );
        case 'failed':
            return <Banner title={t('recording.failed')} isNegative />;
        default:
            return null;
    }
}

function Recorder({
    slug,
    sceneId,
    line,
    onPrevious,
    onSkip,
    onSaved,
}: {
    slug: string;
    sceneId: number;
    line: RecordingLine;
    onPrevious?: () => void;
    onSkip: () => void;
    onSaved: () => void;
}) {
    const { phase, error, levels, ms, clip, start, stop, reset } =
        useRecorder();
    const sound = useSound(failed);
    const [isSaving, setIsSaving] = useState(false);
    const { recording } = line;
    const isBusy = phase === 'asking' || phase === 'recording';
    const saved =
        recording?.tag != null
            ? audio.url(
                  { production: slug, recording: recording.id },
                  { query: { v: recording.tag } },
              )
            : null;
    const heard = clip?.url ?? (isBusy ? null : saved);

    const record = () => {
        sound.stop();
        void start();
    };

    const save = () => {
        if (!clip) {
            return;
        }

        sound.stop();
        router.post(
            store.url({ production: slug, scene: sceneId, block: line.id }),
            { audio: new File([clip.file], 'recording'), hash: line.hash },
            {
                forceFormData: true,
                preserveScroll: true,
                preserveState: true,
                onStart: () => setIsSaving(true),
                onFinish: () => setIsSaving(false),
                onSuccess: onSaved,
                onError: (errors) => {
                    toast.error(
                        Object.values(errors)[0] ??
                            t('common.something_went_wrong'),
                    );

                    if ('hash' in errors) {
                        reset();
                    }
                },
                // The recording is still here, to try again.
                onNetworkError: () => {
                    toast.error(t('recording.no_connection'));

                    return false;
                },
            },
        );
    };

    const status =
        phase === 'asking'
            ? t('recording.asking')
            : phase === 'recording'
              ? t('recording.running')
              : phase === 'recorded'
                ? t('recording.recorded')
                : recording?.status === 'processing'
                  ? t('recording.processing')
                  : recording?.status === 'ok'
                    ? t('recording.saved')
                    : t('recording.record');

    return (
        <>
            <Trouble line={line} />
            {line.cue && (
                <div className="text-muted">
                    <p className="text-small font-bold tracking-wide uppercase">
                        {line.cue.speaker}
                    </p>
                    <p>{line.cue.text}</p>
                </div>
            )}
            <section className="rounded-lg border-2 border-green-bright bg-surface px-4.5 py-4">
                <h2 className="text-caption font-semibold tracking-wider text-muted uppercase">
                    {t('recording.your_text')}
                </h2>
                <p className="mt-1.5 text-xl leading-snug font-semibold break-words whitespace-pre-line">
                    {line.text.map(({ text, is_direction }, index) =>
                        is_direction ? (
                            <em
                                key={index}
                                className="text-ui font-normal text-(--mark-direction)"
                            >
                                {text}
                            </em>
                        ) : (
                            <span key={index}>{text}</span>
                        ),
                    )}
                </p>
            </section>
            <div className="flex items-center gap-3 rounded-lg border bg-surface px-3.5 py-3">
                <div
                    aria-hidden="true"
                    className="flex h-12 min-w-0 flex-1 items-center gap-0.75 overflow-hidden"
                >
                    {bars(levels, BARS, phase === 'recorded').map(
                        (level, index) => (
                            <div
                                key={index}
                                className="min-w-0.5 flex-1 rounded-sm bg-muted"
                                style={{ height: `${10 + level * 90}%` }}
                            />
                        ),
                    )}
                </div>
                <p className="text-lg font-bold tabular-nums">
                    {clock(
                        phase === 'idle' ? (recording?.duration_ms ?? 0) : ms,
                    )}
                </p>
            </div>
            {error && (
                <Banner title={t(`recording.error_${error}`)} isNegative />
            )}
            <div className="mt-1 grid grid-cols-[1fr_auto_1fr] items-center gap-2">
                <Button
                    variant="outline"
                    className="min-h-12 px-2"
                    disabled={phase !== 'recorded' || isSaving}
                    onClick={record}
                >
                    {t('recording.retry')}
                </Button>
                <button
                    type="button"
                    aria-label={t(
                        phase === 'recording'
                            ? 'recording.stop'
                            : 'recording.record',
                    )}
                    disabled={phase === 'asking' || isSaving}
                    onClick={phase === 'recording' ? stop : record}
                    className="flex size-21 items-center justify-center rounded-full border-4 bg-surface text-green-bright hover:bg-soft disabled:opacity-50"
                >
                    {phase === 'recording' ? (
                        <Square className="size-8 fill-current" />
                    ) : (
                        <Mic className="size-9" />
                    )}
                </button>
                <Button
                    variant="outline"
                    className="min-h-12 px-2"
                    disabled={heard === null}
                    onClick={() =>
                        sound.isPlaying
                            ? sound.stop()
                            : heard !== null && sound.play(heard)
                    }
                >
                    {sound.isPlaying ? (
                        <Square aria-hidden="true" />
                    ) : (
                        <Play aria-hidden="true" />
                    )}
                    {sound.isPlaying
                        ? t('recording.stop_listening')
                        : t('recording.listen')}
                </Button>
            </div>
            <p role="status" className="text-center text-small text-muted">
                {status}
            </p>
            <div className="mt-auto flex flex-col gap-2 pt-4">
                <Button
                    className="min-h-13"
                    disabled={phase !== 'recorded' || isSaving}
                    onClick={save}
                >
                    {isSaving ? t('recording.saving') : t('recording.save')}
                </Button>
                <div className="flex flex-wrap justify-center gap-x-2">
                    {onPrevious && (
                        <Button
                            variant="ghost"
                            className="font-normal underline"
                            disabled={isSaving}
                            onClick={onPrevious}
                        >
                            {t('recording.previous')}
                        </Button>
                    )}
                    <Button
                        variant="ghost"
                        className="font-normal underline"
                        disabled={isSaving}
                        onClick={onSkip}
                    >
                        {line.group === 'done'
                            ? t('recording.next')
                            : t('recording.skip')}
                    </Button>
                    {recording && (
                        <ConfirmDialog
                            title={t('recording.remove')}
                            description={t('common.irreversible')}
                            onConfirm={() => {
                                sound.stop();
                                router.delete(
                                    destroy({
                                        production: slug,
                                        recording: recording.id,
                                    }),
                                    {
                                        preserveScroll: true,
                                        preserveState: true,
                                        onError: failed,
                                    },
                                );
                            }}
                        >
                            <Button
                                variant="ghost"
                                className="font-normal underline"
                                disabled={isSaving}
                            >
                                {t('recording.remove')}
                            </Button>
                        </ConfirmDialog>
                    )}
                </div>
            </div>
        </>
    );
}
