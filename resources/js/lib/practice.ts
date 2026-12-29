import { region, t } from '@/lib/i18n';
import type { PracticeCard, PracticeMode, PracticeSettings } from '@/types';

export const practiceModes: PracticeMode[] = [
    'read',
    'listen',
    'partner',
    'cue',
];

export const tempos = [0.8, 1, 1.2];

/** How long the tool stays silent before it goes on by itself. */
export const SILENCE_MS = 4000;

/** What happens at a card: it sounds, its last words sound, or the player speaks. */
export type Step = { card: number; kind: 'play' | 'cue' | 'wait' };

export function stepsOf(
    cards: PracticeCard[],
    mode: PracticeMode,
    {
        read_directions,
        play_music,
    }: Pick<PracticeSettings, 'read_directions' | 'play_music'>,
    startUid: string | null = null,
): Step[] {
    const start = Math.max(
        0,
        cards.findIndex(({ uid }) => uid === startUid),
    );
    const steps: Step[] = [];

    cards.forEach(({ type, line, music }, card) => {
        if (card < start || mode === 'read') {
            return;
        }

        if (mode === 'cue') {
            if (line?.is_mine) {
                const before = cards.findLastIndex(
                    (each, index) => index < card && each.line,
                );

                if (before >= 0) {
                    steps.push({ card: before, kind: 'cue' });
                }

                steps.push({ card, kind: 'wait' });
            }
        } else if (line) {
            steps.push({
                card,
                kind: mode === 'partner' && line.is_mine ? 'wait' : 'play',
            });
        } else if (
            (type === 'direction' && read_directions) ||
            (music && play_music)
        ) {
            steps.push({ card, kind: 'play' });
        }
    });

    return steps;
}

/** Which line this is, of how many; with cues only the own lines count. */
export function progressAt(
    cards: PracticeCard[],
    mode: PracticeMode,
    steps: Step[],
    at: number,
): { number: number; total: number } {
    const counts = ({ line }: PracticeCard) =>
        mode === 'cue' ? line?.is_mine : line;
    const step = steps[at];
    // A cue belongs to the own line after it.
    const card = (step?.kind === 'cue' ? steps[at + 1] : step)?.card ?? 0;

    return {
        number: cards.slice(0, card + 1).filter(counts).length,
        total: cards.filter(counts).length,
    };
}

/** Whether every line is behind: what is left is music. */
export const isPastLines = (
    cards: PracticeCard[],
    steps: Step[],
    at: number,
): boolean =>
    steps.some(({ card }) => cards[card].line) &&
    steps.slice(at).every(({ card }) => cards[card].music);

/** What sounded last, to hear again. */
export const repeatFrom = (steps: Step[], at: number): number =>
    Math.max(
        0,
        steps.findLastIndex(
            ({ kind }, index) => index <= at && kind !== 'wait',
        ),
    );

/**
 * Where the cue starts in a recording of the whole line, in seconds. The
 * share of the text gives a guess; the longest silence near it is where the
 * speaker took a breath. `levels` holds the loudness per hundredth second.
 */
export function cueStart(levels: number[], share: number): number {
    const guess = Math.round(levels.length * (1 - share));
    const reach = Math.max(30, Math.round(levels.length * 0.2));
    const quiet = Math.max(0, ...levels) * 0.08;
    let best = { length: 0, end: 0 };
    let length = 0;

    for (
        let index = Math.max(0, guess - reach);
        index < Math.min(levels.length, guess + reach);
        index++
    ) {
        length = levels[index] <= quiet ? length + 1 : 0;

        if (length > best.length) {
            best = { length, end: index + 1 };
        }
    }

    // Shorter than this is a pause between two sounds of one word.
    const start = best.length >= 12 ? best.end - 5 : guess - 20;

    return Math.max(0, start) / 100;
}

export const cueShare = (cue: string, spoken: string): number =>
    Math.min(1, cue.replace(/^… /, '').length / Math.max(1, spoken.length));

/** 'Opname van Greet', 'jouw opname' or the computer. */
export function sourceLabel({ line }: PracticeCard, isMissing = false): string {
    const recording = isMissing ? null : line?.recording;

    return recording
        ? line!.is_mine
            ? t('practice.own_recording')
            : t('practice.recording_of', { name: recording.by })
        : t('practice.computer');
}

export type SpeakerVoice = {
    speaker: string;
    label: string;
    /** A line to try the voice with. */
    card: PracticeCard;
};

/** The voices of the others, in the order they speak. */
export function voicesIn(cards: PracticeCard[]): SpeakerVoice[] {
    const speakers = new Map<string, PracticeCard[]>();

    for (const card of cards) {
        if (card.line && !card.line.is_mine) {
            const { speaker } = card.line;
            speakers.set(speaker, [...(speakers.get(speaker) ?? []), card]);
        }
    }

    return [...speakers].map(([speaker, lines]) => {
        const recorded = lines.filter(({ line }) => line?.recording);
        const names = [
            ...new Set(recorded.map(({ line }) => line!.recording!.by)),
        ];
        const rest = lines.length - recorded.length;

        return {
            speaker,
            card: recorded[0] ?? lines[0],
            label: [
                ...names.map((name) => t('practice.recording_of', { name })),
                ...(names.length === 0
                    ? [t('practice.computer')]
                    : rest === 0
                      ? []
                      : [
                            rest === 1
                                ? t('practice.lines_computer_one')
                                : t('practice.lines_computer_many', {
                                      count: rest,
                                  }),
                        ]),
            ].join(', '),
        };
    });
}

export const tempoLabel = (tempo: number) => `${tempo.toLocaleString(region)}×`;

/** What stays on this device: where someone was, and what they knew. */
export type Bookmark = {
    mode: PracticeMode;
    /** The line to begin with. */
    start: string | null;
    /** The line where they stopped. */
    at: string | null;
    known: Record<string, boolean>;
};

const isObject = (value: unknown): value is Record<string, unknown> =>
    typeof value === 'object' && value !== null && !Array.isArray(value);

export function readBookmark(
    raw: string | null,
    cards: PracticeCard[],
): Bookmark {
    let kept: Record<string, unknown> = {};

    try {
        const value: unknown = JSON.parse(raw ?? '{}');
        kept = isObject(value) ? value : {};
    } catch {
        // Damaged: start afresh.
    }

    const isHere = (uid: unknown): uid is string =>
        cards.some((card) => card.uid === uid);
    const hasOwn = cards.some(({ line }) => line?.is_mine);
    const mode = practiceModes.find((each) => each === kept.mode);

    return {
        mode:
            mode && (hasOwn || mode === 'read' || mode === 'listen')
                ? mode
                : hasOwn
                  ? 'partner'
                  : 'listen',
        start: isHere(kept.start) ? kept.start : null,
        at: isHere(kept.at) ? kept.at : null,
        known: Object.fromEntries(
            Object.entries(isObject(kept.known) ? kept.known : {}).filter(
                (entry): entry is [string, boolean] =>
                    isHere(entry[0]) && typeof entry[1] === 'boolean',
            ),
        ),
    };
}
