import { useCallback, useEffect, useRef, useState } from 'react';
import { levelOf, MAX_MS, recordingFormat } from '@/lib/recording';

export type RecorderError =
    | 'denied'
    | 'missing'
    | 'insecure'
    | 'unsupported'
    | 'failed';

type State = {
    phase: 'idle' | 'asking' | 'recording' | 'recorded';
    error: RecorderError | null;
    levels: number[];
    ms: number;
    clip: { file: Blob; url: string } | null;
};

const empty: State = {
    phase: 'idle',
    error: null,
    levels: [],
    ms: 0,
    clip: null,
};

function errorOf(error: unknown): RecorderError {
    const name = error instanceof DOMException ? error.name : '';

    return name === 'NotAllowedError'
        ? 'denied'
        : name === 'NotFoundError'
          ? 'missing'
          : 'failed';
}

/** One recording at a time from the microphone, a minute at most. */
export function useRecorder() {
    const [state, setState] = useState<State>(empty);
    /** Ends what is running, with or without keeping it. */
    const end = useRef<((isKept: boolean) => void) | null>(null);
    const url = useRef<string | null>(null);

    const reset = useCallback(() => {
        end.current?.(false);
        end.current = null;

        if (url.current) {
            URL.revokeObjectURL(url.current);
            url.current = null;
        }

        setState(empty);
    }, []);

    useEffect(() => reset, [reset]);

    const start = async () => {
        reset();

        if (!('mediaDevices' in navigator) || !('MediaRecorder' in window)) {
            setState({
                ...empty,
                error: window.isSecureContext ? 'unsupported' : 'insecure',
            });

            return;
        }

        let isKept = true;
        let isOver = false;
        let finish = () => {
            isOver = true;
        };
        const stop = (keep: boolean) => {
            isKept = keep;
            finish();
        };
        end.current = stop;
        setState({ ...empty, phase: 'asking' });
        // Safari only lets it listen when it is made in the click itself.
        const context = new AudioContext();

        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                audio: true,
            });
            const release = () => {
                stream.getTracks().forEach((track) => track.stop());
                void context.close();
            };

            // Meanwhile the player went to another line.
            if (isOver) {
                release();

                return;
            }

            const analyser = context.createAnalyser();
            context.createMediaStreamSource(stream).connect(analyser);
            const samples = new Float32Array(analyser.fftSize);
            const recorder = new MediaRecorder(stream, {
                mimeType: recordingFormat((format) =>
                    MediaRecorder.isTypeSupported(format),
                ),
                audioBitsPerSecond: 96_000,
            });
            const pieces: Blob[] = [];
            const started = performance.now();
            const timer = window.setInterval(() => {
                analyser.getFloatTimeDomainData(samples);
                const level = levelOf(samples);
                const ms = performance.now() - started;
                setState((now) => ({
                    ...now,
                    ms: Math.min(ms, MAX_MS),
                    levels: [...now.levels, level],
                }));

                if (ms >= MAX_MS) {
                    finish();
                }
            }, 100);
            // A phone stops the microphone when the screen goes away.
            const hide = () => document.hidden && finish();
            document.addEventListener('visibilitychange', hide);

            finish = () => {
                if (recorder.state !== 'inactive') {
                    recorder.stop();
                }
            };
            stream
                .getTracks()
                .forEach((track) => track.addEventListener('ended', finish));
            recorder.addEventListener('dataavailable', ({ data }) =>
                pieces.push(data),
            );
            recorder.addEventListener('stop', () => {
                window.clearInterval(timer);
                document.removeEventListener('visibilitychange', hide);
                release();

                if (end.current === stop) {
                    end.current = null;
                }

                if (!isKept) {
                    return;
                }

                const file = new Blob(pieces, { type: recorder.mimeType });

                if (file.size === 0) {
                    setState({ ...empty, error: 'failed' });

                    return;
                }

                url.current = URL.createObjectURL(file);
                const clip = { file, url: url.current };
                setState((now) => ({ ...now, phase: 'recorded', clip }));
            });
            recorder.start();
            setState({ ...empty, phase: 'recording' });
        } catch (error) {
            void context.close();

            if (!isOver) {
                setState({ ...empty, error: errorOf(error) });
            }
        }
    };

    return { ...state, start, stop: () => end.current?.(true), reset };
}
