import type { Language } from '@/lib/i18n';
import { regions } from '@/lib/i18n';
import { cueStart } from '@/lib/practice';

/** What has to sound. */
export type Sound = {
    /** The recording, if there is one. */
    url: string | null;
    /** For the voice of the browser. */
    text: string;
    /** Whose line it is; null for a direction. */
    speaker: string | null;
    /** The share of the recording to play, counted from its end. */
    share: number;
    tempo: number;
};

type Clip = { url: string; data: ArrayBuffer };

const PITCHES = [1, 0.8, 1.2, 0.9, 1.1];

/** A short silence, so that a phone lets this player make sound later on. */
const SILENCE =
    'data:audio/wav;base64,UklGRiwAAABXQVZFZm10IBAAAAABAAEAQB8AAIA+AAACABAAZGF0YQgAAAAAAAAAAAAAAA==';

const isAborted = (signal: AbortSignal) => signal.aborted;

/** How two characters get different voices when there are only a few. */
export const voiceIndex = (speaker: number, voices: number) => ({
    voice: voices === 0 ? 0 : speaker % voices,
    pitch: PITCHES[
        (voices === 0 ? speaker : Math.floor(speaker / voices)) % PITCHES.length
    ],
});

/**
 * The voices of the device itself in the language of the script. Others send the script to the maker
 * of the browser, so those only sound where there is nothing else.
 */
export function deviceVoices<
    T extends Pick<SpeechSynthesisVoice, 'lang' | 'localService'>,
>(voices: T[], language: Language): T[] {
    const known = voices.filter(
        ({ lang }) => lang.toLowerCase().split(/[-_]/)[0] === language,
    );
    // Of a language that is spoken in more countries, the one of the tool.
    const near = known.filter(
        ({ lang }) => lang.replace('_', '-') === regions[language],
    );
    const own = (near.length > 0 ? [near, known] : [known])
        .map((group) => group.filter(({ localService }) => localService))
        .find((group) => group.length > 0);

    return own ?? (near.length > 0 ? near : known);
}

/** How long the text takes, for when nothing can say it. */
export const speakingTime = (text: string, tempo: number) =>
    (500 + text.split(/\s+/).length * 400) / tempo;

const pause = (ms: number, signal: AbortSignal) =>
    new Promise<void>((resolve) => {
        const timer = window.setTimeout(resolve, ms);
        signal.addEventListener('abort', () => {
            window.clearTimeout(timer);
            resolve();
        });
    });

/** Plays the lines of a scene one after another, from a file or spoken by the browser. */
export class VoicePlayer {
    private readonly audio = new Audio();
    private readonly clips = new Map<string, Promise<Clip>>();
    private readonly speakers: string[];
    /** Chrome forgets a voice that nobody holds on to. */
    // eslint-disable-next-line no-unused-private-class-members
    private utterance: SpeechSynthesisUtterance | null = null;

    constructor(
        speakers: string[],
        private readonly language: Language,
    ) {
        this.speakers = [...new Set(speakers)];
        // Without this the voice gets lower when it goes slower.
        this.audio.preservesPitch = true;
        // Some browsers only fetch the list when it is asked for.
        window.speechSynthesis?.getVoices();
    }

    /** Call in the tap itself: a phone allows no sound otherwise. */
    unlock(): void {
        if (!this.audio.src) {
            this.audio.src = SILENCE;
            this.audio.play().catch(() => {});
            window.speechSynthesis?.speak(new SpeechSynthesisUtterance(''));
        }
    }

    /** Fetches a recording that is up next. */
    prepare(url: string | null): void {
        if (url) {
            this.load(url).catch(() => {});
        }
    }

    /**
     * Resolves when it has sounded, or was stopped. Tells when the recording
     * is not there and the computer takes over.
     */
    async play(
        sound: Sound,
        signal: AbortSignal,
        onMissing?: () => void,
    ): Promise<void> {
        if (sound.url) {
            try {
                const clip = await this.load(sound.url);

                if (!isAborted(signal)) {
                    await this.playClip(clip, sound, signal);
                }

                return;
            } catch {
                if (isAborted(signal)) {
                    return;
                }

                onMissing?.();
            }
        }

        // Music that is gone leaves no pause.
        if (sound.text !== '') {
            await this.speak(sound, signal);
        }
    }

    dispose(): void {
        this.audio.pause();
        window.speechSynthesis?.cancel();
        this.clips.forEach((clip) => this.forget(clip));
        this.clips.clear();
    }

    private load(url: string): Promise<Clip> {
        const known = this.clips.get(url);

        if (known) {
            return known;
        }

        const clip = fetch(url).then(async (response) => {
            if (!response.ok) {
                throw new Error(String(response.status));
            }

            const data = await response.arrayBuffer();

            return {
                data,
                url: URL.createObjectURL(
                    new Blob([data], { type: 'audio/mp4' }),
                ),
            };
        });
        this.clips.set(url, clip);
        clip.catch(() => this.clips.delete(url));

        // Only what plays, what comes next and one to repeat.
        for (const [old, oldClip] of [...this.clips].slice(0, -3)) {
            this.clips.delete(old);
            this.forget(oldClip);
        }

        return clip;
    }

    private forget(clip: Promise<Clip>): void {
        clip.then(({ url }) => URL.revokeObjectURL(url)).catch(() => {});
    }

    private async playClip(
        clip: Clip,
        { share, tempo }: Sound,
        signal: AbortSignal,
    ): Promise<void> {
        const from = share < 1 ? await this.findCue(clip, share) : 0;

        if (isAborted(signal)) {
            return;
        }

        const { audio } = this;

        await new Promise<void>((resolve, reject) => {
            const events = new AbortController();
            const on = (name: string, action: () => void) =>
                audio.addEventListener(name, action, {
                    signal: events.signal,
                });
            const finish = (action: () => void) => () => {
                events.abort();
                action();
            };

            on('ended', finish(resolve));
            on(
                'error',
                finish(() => reject(new Error('audio'))),
            );
            on('loadedmetadata', () => {
                audio.playbackRate = tempo;
                audio.currentTime = from;
            });
            signal.addEventListener(
                'abort',
                finish(() => {
                    audio.pause();
                    resolve();
                }),
                { once: true },
            );

            audio.src = clip.url;
            audio
                .play()
                .catch(
                    finish(() =>
                        isAborted(signal)
                            ? resolve()
                            : reject(new Error('audio')),
                    ),
                );
        });
    }

    private async findCue({ data }: Clip, share: number): Promise<number> {
        const sound = await new OfflineAudioContext(
            1,
            1,
            16_000,
            // Decoding takes the bytes away, so it gets its own.
        ).decodeAudioData(data.slice(0));
        const samples = sound.getChannelData(0);
        const size = Math.round(sound.sampleRate / 100);
        const levels = Array.from(
            { length: Math.floor(samples.length / size) },
            (_, index) => {
                let sum = 0;

                for (let at = index * size; at < (index + 1) * size; at++) {
                    sum += samples[at] ** 2;
                }

                return Math.sqrt(sum / size);
            },
        );

        return cueStart(levels, share);
    }

    private async speak(
        { text, speaker, tempo }: Sound,
        signal: AbortSignal,
    ): Promise<void> {
        const time = speakingTime(text, tempo);
        const speech = window.speechSynthesis;

        if (!speech || isAborted(signal)) {
            await pause(time, signal);

            return;
        }

        const voices = deviceVoices(speech.getVoices(), this.language);
        const index = voiceIndex(
            speaker === null ? 0 : this.speakers.indexOf(speaker),
            voices.length,
        );
        const utterance = new SpeechSynthesisUtterance(text);
        utterance.lang = regions[this.language];
        utterance.voice = voices[index.voice] ?? null;
        utterance.pitch = speaker === null ? 0.6 : index.pitch;
        utterance.rate = tempo;
        this.utterance = utterance;

        await new Promise<void>((resolve) => {
            let hasStarted = false;
            const timers = [
                // No voice on this device: the scene goes on in silence.
                window.setTimeout(() => {
                    if (!hasStarted) {
                        timers.push(window.setTimeout(end, time));
                    }
                }, 3000),
                // A browser that forgets to say it is done.
                window.setTimeout(() => end(), time * 3 + 5000),
            ];
            const end = () => {
                timers.forEach((timer) => window.clearTimeout(timer));
                resolve();
            };

            utterance.addEventListener('start', () => {
                hasStarted = true;
            });
            utterance.addEventListener('end', end);
            utterance.addEventListener('error', () => {
                if (isAborted(signal)) {
                    end();
                } else {
                    timers.push(window.setTimeout(end, time));
                }
            });
            signal.addEventListener('abort', () => {
                speech.cancel();
                end();
            });
            speech.speak(utterance);
        });

        this.utterance = null;
    }
}
