import { Head, Link, router, usePage } from '@inertiajs/react';
import { Pause, Play } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import PracticeCard from '@/components/practice-card';
import PracticeSettingsPanel from '@/components/practice-settings';
import ProgressBar from '@/components/progress-bar';
import { Button } from '@/components/ui/button';
import { postJson } from '@/editor/request';
import { useAccountAppearance } from '@/hooks/use-appearance';
import { usePractice } from '@/hooks/use-practice';
import { useOffline } from '@/hooks/use-offline';
import { t } from '@/lib/i18n';
import {
    dropSettings,
    isUnreachable,
    queueCount,
    queuedSettings,
    queueSettings,
    today,
} from '@/lib/offline-queue';
import type { Bookmark } from '@/lib/practice';
import {
    practiceModes,
    progressAt,
    readBookmark,
    tempoLabel,
    tempos,
} from '@/lib/practice';
import { cn } from '@/lib/utils';
import {
    clip,
    finish,
    index as overview,
    settings as saveSettings,
} from '@/routes/productions/practice';
import { show as playMusic } from '@/routes/productions/music/recording';
import { audio } from '@/routes/productions/recording';
import type {
    PracticeCard as Card,
    PracticeMode,
    PracticeSettings,
    PracticeSpeech,
    SceneRef,
} from '@/types';

type Props = {
    scene: SceneRef;
    memberId: number;
    revision: number | null;
    roles: string[];
    cards: Card[];
    speech: PracticeSpeech;
    settings: PracticeSettings;
};

/** How often to ask whether the server has said more. */
const ASK_MS = 5000;
const ASK_TIMES = 24;

export default function PracticeScenePage(props: Props) {
    const { currentProduction: production, auth } = usePage().props;
    useAccountAppearance();
    useOffline();

    return production && auth.user ? (
        <PracticeScreen
            key={props.scene.id}
            {...props}
            production={production.slug}
            user={auth.user.id}
        />
    ) : null;
}

function PracticeScreen({
    production,
    user,
    scene,
    memberId,
    revision,
    roles,
    cards: startCards,
    speech,
    settings: startSettings,
}: Props & { production: string; user: number }) {
    // Stays on this device; nobody else sees where someone was.
    const key = `practice:${memberId}:${scene.id}`;
    const [bookmark, setBookmark] = useState<Bookmark>(() =>
        readBookmark(window.localStorage.getItem(key), startCards),
    );
    const [settings, setSettings] = useState(
        () => queuedSettings(user) ?? startSettings,
    );
    // The same ones, also when the page asks for more speech.
    const [cards] = useState(startCards);
    const [isChoosing, setIsChoosing] = useState(false);
    const hasOwn = cards.some(({ line }) => line?.is_mine);

    useEffect(() => {
        window.localStorage.setItem(key, JSON.stringify(bookmark));
    }, [key, bookmark]);

    useEffect(() => {
        if (speech.is_complete) {
            return;
        }

        let times = 0;
        const timer = window.setInterval(() => {
            if (++times >= ASK_TIMES) {
                window.clearInterval(timer);
            }

            router.reload({
                only: ['speech'],
                showProgress: false,
                onNetworkError: () => false,
            });
        }, ASK_MS);

        return () => window.clearInterval(timer);
    }, [speech.is_complete]);

    const mark = (change: Partial<Bookmark>) =>
        setBookmark((now) => ({ ...now, ...change }));

    const change = (part: Partial<PracticeSettings>) => {
        const next = { ...settings, ...part };
        setSettings(next);
        router.put(saveSettings(production), next, {
            only: ['settings'],
            preserveState: true,
            preserveScroll: true,
            showProgress: false,
            onSuccess: () => dropSettings(user),
            onNetworkError: () => {
                queueSettings(user, production, next);

                return false;
            },
            onError: () => {
                toast.error(t('common.something_went_wrong'));
            },
        });
    };

    const urlOf = ({ uid, line, music }: Card) => {
        if (music) {
            return playMusic.url(
                { production, musicItem: music.id },
                { query: { v: music.tag } },
            );
        }

        const said = speech.clips[uid];

        return line?.recording
            ? audio.url(
                  { production, recording: line.recording.id },
                  { query: { v: line.recording.tag } },
              )
            : said
              ? clip.url(
                    { production, clip: said.id },
                    { query: { v: said.tag } },
                )
              : null;
    };

    const title = `${t('common.scene', { number: scene.number })} · ${scene.title}`;
    const subtitle = [
        revision !== null && t('revision.number', { number: revision }),
        roles.length > 0 && t('practice.you_play', { roles: roles.join(', ') }),
    ].filter(Boolean);

    return (
        <div className="flex h-dvh flex-col">
            <Head title={title} />
            <header className="border-b bg-surface px-5 py-3">
                <div className="mx-auto flex max-w-xl flex-col gap-3">
                    <div className="flex items-center justify-between gap-3">
                        <div className="min-w-0">
                            <h1 className="font-serif text-lg font-semibold break-words">
                                {isChoosing ? t('practice.settings') : title}
                            </h1>
                            <p className="text-small text-muted">
                                {isChoosing ? title : subtitle.join(' · ')}
                            </p>
                        </div>
                        {isChoosing ? (
                            <Button
                                variant="ghost"
                                className="font-normal underline"
                                onClick={() => setIsChoosing(false)}
                            >
                                {t('practice.ready')}
                            </Button>
                        ) : (
                            <Link
                                href={overview(production)}
                                className="flex min-h-11 items-center underline"
                            >
                                {t('practice.scenes')}
                            </Link>
                        )}
                    </div>
                    {!isChoosing && (
                        <div
                            role="group"
                            aria-label={t('practice.mode')}
                            className="flex overflow-hidden rounded-md border"
                        >
                            {practiceModes.map((mode) => (
                                <button
                                    key={mode}
                                    type="button"
                                    aria-pressed={mode === bookmark.mode}
                                    disabled={
                                        !hasOwn &&
                                        (mode === 'partner' || mode === 'cue')
                                    }
                                    onClick={() => mark({ mode, at: null })}
                                    className={cn(
                                        'min-h-11 flex-auto px-1 text-small -outline-offset-2 disabled:opacity-50',
                                        mode === bookmark.mode
                                            ? 'bg-slate font-semibold text-on-slate'
                                            : 'enabled:hover:bg-soft',
                                    )}
                                >
                                    {t(`practice.mode_${mode}`)}
                                </button>
                            ))}
                        </div>
                    )}
                </div>
            </header>
            {isChoosing ? (
                <main className="flex-1 overflow-y-auto px-5 py-4">
                    <div className="mx-auto max-w-xl">
                        <PracticeSettingsPanel
                            cards={cards}
                            settings={settings}
                            start={bookmark.start}
                            urlOf={urlOf}
                            onChange={change}
                            onStart={(start) => mark({ start, at: null })}
                        />
                    </div>
                </main>
            ) : bookmark.mode === 'read' ? (
                <main className="flex-1 overflow-y-auto px-5 py-4">
                    <div className="mx-auto flex max-w-xl flex-col gap-2.5">
                        {cards.map((card) => (
                            <PracticeCard key={card.uid} card={card} />
                        ))}
                    </div>
                </main>
            ) : (
                <Player
                    key={bookmark.mode}
                    cards={cards}
                    mode={bookmark.mode}
                    bookmark={bookmark}
                    settings={settings}
                    urlOf={urlOf}
                    onMark={mark}
                    onTempo={() =>
                        change({
                            tempo: tempos[
                                (tempos.indexOf(settings.tempo) + 1) %
                                    tempos.length
                            ],
                        })
                    }
                    onSettings={() => setIsChoosing(true)}
                    onFinish={() =>
                        postJson(
                            finish.url({ production, scene: scene.id }),
                            {},
                        ).catch((error: unknown) => {
                            if (isUnreachable(error)) {
                                queueCount(user, {
                                    production,
                                    scene: scene.id,
                                    revision,
                                    times: 1,
                                    on: today(),
                                });
                            } else {
                                toast.error(t('practice.not_counted'));
                            }
                        })
                    }
                />
            )}
        </div>
    );
}

function Player({
    cards,
    mode,
    bookmark: { start, at, known },
    settings,
    urlOf,
    onMark,
    onTempo,
    onSettings,
    onFinish,
}: {
    cards: Card[];
    mode: Exclude<PracticeMode, 'read'>;
    bookmark: Bookmark;
    settings: PracticeSettings;
    urlOf: (card: Card) => string | null;
    onMark: (change: Partial<Bookmark>) => void;
    onTempo: () => void;
    onSettings: () => void;
    onFinish: () => void;
}) {
    const practice = usePractice({
        cards,
        mode,
        start,
        at,
        settings,
        urlOf,
        onMove: (uid) => onMark({ at: uid }),
        onFinish,
    });
    const { steps, step, status, shown } = practice;
    const isRunning = status === 'running';
    const isDone = status === 'done';
    const current = useRef<HTMLElement | null>(null);
    const progress = progressAt(cards, mode, steps, practice.at);
    const own = cards.filter(({ line }) => line?.is_mine);
    const asks =
        mode === 'cue' && !isDone && step?.kind === 'wait' && practice.isShown;

    useEffect(() => {
        current.current?.scrollIntoView({
            block: 'center',
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)')
                .matches
                ? 'auto'
                : 'smooth',
        });
    }, [practice.at, asks]);

    /** With cues only what was already asked is in sight. */
    const isVisible = (index: number) =>
        mode !== 'cue' ||
        steps.slice(0, practice.at + 1).some(({ card }) => card === index);

    const answer = (isKnown: boolean) => {
        const card = step && cards[step.card];

        if (card) {
            onMark({ known: { ...known, [card.uid]: isKnown } });
        }

        practice.goOn();
    };

    const isWaiting = step?.kind === 'wait' && !practice.isShown && !isDone;
    const message = isDone
        ? mode === 'cue'
            ? t('practice.known', {
                  count: own.filter(({ uid }) => known[uid]).length,
                  total: own.length,
              })
            : t('practice.end')
        : isWaiting
          ? t('practice.your_turn')
          : '';

    return (
        <>
            <main className="flex-1 overflow-y-auto px-5 py-4">
                <div className="mx-auto flex max-w-xl flex-col gap-2.5">
                    {cards.map((card, index) => {
                        if (!isVisible(index)) {
                            return null;
                        }

                        const isCurrent = !isDone && step?.card === index;
                        const isMine = card.line?.is_mine ?? false;
                        const isHidden =
                            isMine &&
                            mode !== 'listen' &&
                            !shown.includes(card.uid);
                        const isTurn = isCurrent && step.kind === 'wait';

                        return (
                            <PracticeCard
                                key={card.uid}
                                ref={isCurrent ? current : undefined}
                                card={card}
                                isCurrent={isCurrent}
                                isSounding={
                                    isCurrent &&
                                    isRunning &&
                                    step.kind !== 'wait'
                                }
                                isHidden={isHidden}
                                isCue={mode === 'cue' && !isMine}
                                isMissing={practice.missing.includes(card.uid)}
                                hasSources={
                                    mode === 'listen' ||
                                    (mode === 'partner' && !isMine)
                                }
                                hint={isTurn ? t('practice.tap') : undefined}
                                onShow={isTurn ? practice.show : undefined}
                                onSkip={
                                    isCurrent && card.music
                                        ? practice.next
                                        : undefined
                                }
                            />
                        );
                    })}
                </div>
            </main>
            {asks && (
                <div className="px-5 pb-3">
                    <div className="mx-auto flex max-w-xl gap-2">
                        <Button
                            variant="outline"
                            className="flex-1"
                            onClick={() => answer(true)}
                        >
                            {t('practice.knew')}
                        </Button>
                        <Button
                            variant="outline"
                            className="flex-1"
                            onClick={() => answer(false)}
                        >
                            {t('practice.did_not_know')}
                        </Button>
                    </div>
                </div>
            )}
            <section
                aria-label={t('practice.controls')}
                className="border-t bg-surface px-5 pt-3 pb-[calc(1rem+env(safe-area-inset-bottom))]"
            >
                <div className="mx-auto flex max-w-xl flex-col gap-3">
                    <div className="flex items-center gap-2.5 text-caption text-muted">
                        <p>
                            {t(
                                mode === 'cue'
                                    ? 'practice.own_line'
                                    : 'practice.line',
                                progress,
                            )}
                        </p>
                        <ProgressBar
                            value={isDone ? progress.total : progress.number}
                            total={progress.total}
                        />
                        <p role="status" className="font-semibold text-ink">
                            {message}
                        </p>
                    </div>
                    <div className="flex items-center justify-between gap-2">
                        <Button
                            variant="outline"
                            className="min-w-24"
                            disabled={practice.at === 0 && !isDone}
                            onClick={practice.previous}
                        >
                            {t('practice.previous')}
                        </Button>
                        <button
                            type="button"
                            aria-label={t(
                                isRunning
                                    ? 'practice.pause'
                                    : isDone
                                      ? 'practice.again'
                                      : 'practice.play',
                            )}
                            onClick={practice.toggle}
                            className="flex size-16 shrink-0 items-center justify-center rounded-full border bg-green text-on-green shadow-button"
                        >
                            {isRunning ? (
                                <Pause className="size-7 fill-current" />
                            ) : (
                                <Play className="size-7 fill-current" />
                            )}
                        </button>
                        <Button
                            variant="outline"
                            className="min-w-24"
                            disabled={isDone}
                            onClick={practice.next}
                        >
                            {t('practice.next')}
                        </Button>
                    </div>
                    <div className="grid grid-cols-3 gap-2">
                        <Button
                            variant="outline"
                            className="bg-ground px-1 font-normal"
                            onClick={onTempo}
                        >
                            {`${t('practice.tempo')} ${tempoLabel(settings.tempo)}`}
                        </Button>
                        <Button
                            variant="outline"
                            className="bg-ground px-1 font-normal"
                            disabled={isDone}
                            onClick={practice.repeat}
                        >
                            {t('practice.repeat')}
                        </Button>
                        <Button
                            variant="outline"
                            className="bg-ground px-1 font-normal"
                            onClick={onSettings}
                        >
                            {t('practice.settings')}
                        </Button>
                    </div>
                </div>
            </section>
        </>
    );
}
