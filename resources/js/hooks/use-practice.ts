import { useEffect, useRef, useState } from 'react';
import { useScriptLanguage } from '@/hooks/use-script-language';
import type { Step } from '@/lib/practice';
import {
    cueShare,
    isPastLines,
    repeatFrom,
    SILENCE_MS,
    stepsOf,
} from '@/lib/practice';
import { VoicePlayer } from '@/lib/voice';
import type { PracticeCard, PracticeMode, PracticeSettings } from '@/types';

type Status = 'paused' | 'running' | 'done';

type State = {
    at: number;
    status: Status;
    /** Changes to do the same step again. */
    turn: number;
    /** The own lines that were tapped open. */
    shown: string[];
};

export const speakersOf = (cards: PracticeCard[]) =>
    cards.flatMap(({ line }) => (line ? [line.speaker] : []));

/** Goes through a scene card by card, and waits for the player where needed. */
export function usePractice({
    cards,
    mode,
    start,
    at,
    settings: { read_directions, play_music, auto_advance, tempo },
    urlOf,
    onMove,
    onFinish,
}: {
    cards: PracticeCard[];
    mode: PracticeMode;
    start: string | null;
    /** Where to go on. */
    at: string | null;
    settings: PracticeSettings;
    urlOf: (card: PracticeCard) => string | null;
    onMove: (uid: string | null) => void;
    /** Once for every time the last line is behind. */
    onFinish: () => void;
}) {
    const [steps] = useState(() =>
        stepsOf(cards, mode, { read_directions, play_music }, start),
    );
    const [state, setState] = useState<State>(() => ({
        at: Math.max(
            0,
            steps.findIndex(({ card }) => cards[card].uid === at),
        ),
        status: 'paused',
        turn: 0,
        shown: [],
    }));
    /** Recordings that were gone when they had to sound. */
    const [missing, setMissing] = useState<string[]>([]);
    const language = useScriptLanguage();
    const [voice, setVoice] = useState<VoicePlayer | null>(null);
    const isPast = isPastLines(cards, steps, state.at);
    // Whoever comes back during the music at the end was counted before.
    const isCounted = useRef(isPast);
    const latest = useRef({ urlOf, onMove, onFinish });
    const step: Step | undefined = steps[state.at];
    const card = step && cards[step.card];
    const isShown = card !== undefined && state.shown.includes(card.uid);
    const isRunning = state.status === 'running';

    useEffect(() => {
        latest.current = { urlOf, onMove, onFinish };
    });

    useEffect(() => {
        const player = new VoicePlayer(speakersOf(cards), language);
        setVoice(player);

        return () => player.dispose();
    }, [cards, language]);

    const move = (
        to: number,
        status?: Status,
        shown: (uids: string[]) => string[] = (uids) => uids,
    ) =>
        setState((now) => {
            if (to >= steps.length) {
                return { ...now, status: 'done', shown: shown(now.shown) };
            }

            const target = steps[Math.max(0, to)];

            return {
                at: Math.max(0, to),
                status: status ?? now.status,
                turn: now.turn + 1,
                // Whoever comes back to a line has to know it again.
                shown: shown(now.shown).filter(
                    (uid) =>
                        target.kind !== 'wait' ||
                        uid !== cards[target.card].uid,
                ),
            };
        });

    const show = () => {
        if (!card || step.kind !== 'wait') {
            return;
        }

        if (mode === 'cue') {
            setState((now) => ({ ...now, shown: [...now.shown, card.uid] }));
        } else {
            move(state.at + 1, 'running', (uids) => [...uids, card.uid]);
        }
    };

    // What sounds.
    useEffect(() => {
        if (
            !voice ||
            !isRunning ||
            !(card?.spoken || card?.music) ||
            step.kind === 'wait'
        ) {
            return;
        }

        const stop = new AbortController();
        const cue = card.line?.cue ?? '';
        const url = latest.current.urlOf(card);
        const next = steps
            .slice(state.at + 1)
            .find(({ kind }) => kind !== 'wait');
        voice.prepare(next ? latest.current.urlOf(cards[next.card]) : null);

        void voice
            .play(
                {
                    url,
                    text: step.kind === 'cue' ? cue : card.spoken,
                    speaker: card.line?.speaker ?? null,
                    share: step.kind === 'cue' ? cueShare(cue, card.spoken) : 1,
                    // Music keeps its own.
                    tempo: card.music ? 1 : tempo,
                },
                stop.signal,
                () => setMissing((uids) => [...uids, card.uid]),
            )
            .then(() => {
                if (!stop.signal.aborted) {
                    move(state.at + 1);
                }
            });

        return () => stop.abort();
        // A new turn starts the same step again; a new tempo does too.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [voice, isRunning, state.at, state.turn, tempo]);

    // Going on by itself.
    useEffect(() => {
        if (!isRunning || !auto_advance || step?.kind !== 'wait') {
            return;
        }

        const timer = window.setTimeout(
            () => (isShown ? move(state.at + 1) : show()),
            SILENCE_MS,
        );

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [isRunning, auto_advance, state.at, state.turn, isShown]);

    useEffect(() => {
        const isDone = state.status === 'done';

        if (isDone) {
            latest.current.onMove(null);
        } else if (card) {
            latest.current.onMove(card.uid);
        }

        if ((isDone || isPast) && !isCounted.current) {
            isCounted.current = true;
            latest.current.onFinish();
        }
    }, [state.status, card, isPast]);

    // A phone cuts the sound off when its screen goes dark: keep it on while
    // this runs, and wait when the player leaves.
    useEffect(() => {
        if (!isRunning) {
            return;
        }

        let lock: WakeLockSentinel | null = null;
        let isOver = false;
        const hide = () =>
            document.hidden &&
            setState((now) =>
                now.status === 'running' ? { ...now, status: 'paused' } : now,
            );
        document.addEventListener('visibilitychange', hide);

        if ('wakeLock' in navigator) {
            navigator.wakeLock
                .request('screen')
                .then((granted) => {
                    lock = granted;

                    if (isOver) {
                        void lock.release();
                    }
                })
                .catch(() => {});
        }

        return () => {
            isOver = true;
            document.removeEventListener('visibilitychange', hide);
            void lock?.release();
        };
    }, [isRunning]);

    const act = (action: () => void) => () => {
        voice?.unlock();
        action();
    };

    return {
        steps,
        at: state.at,
        step,
        status: state.status,
        shown: state.shown,
        missing,
        isShown,
        toggle: act(() => {
            if (state.status === 'done') {
                isCounted.current = false;
                move(0, 'running', () => []);
            } else {
                move(state.at, isRunning ? 'paused' : 'running');
            }
        }),
        previous: act(() =>
            move(
                state.status === 'done' ? state.at : state.at - 1,
                state.status === 'done' ? 'running' : undefined,
            ),
        ),
        next: act(() => move(state.at + 1)),
        repeat: act(() => move(repeatFrom(steps, state.at), 'running')),
        show: act(show),
        goOn: act(() => move(state.at + 1, 'running')),
    };
}
