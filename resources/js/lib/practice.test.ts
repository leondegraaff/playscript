import { describe, expect, it } from 'vite-plus/test';
import { formatRecentDay } from '@/lib/dates';
import {
    cueShare,
    cueStart,
    isPastLines,
    progressAt,
    readBookmark,
    repeatFrom,
    stepsOf,
    voicesIn,
} from '@/lib/practice';
import { deviceVoices, voiceIndex } from '@/lib/voice';
import type { PracticeCard } from '@/types';

const line = (
    uid: string,
    speaker: string,
    by: string | null = null,
): PracticeCard => ({
    uid,
    type: 'dialogue',
    parts: [],
    spoken: 'Kom je mee?',
    line: {
        speaker,
        is_mine: speaker === 'Maria',
        cue: 'Kom je mee?',
        changed_in: null,
        awaited: null,
        recording: by === null ? null : { id: 1, by, tag: 'x' },
    },
});
const plain = { read_directions: false, play_music: true };
const reading = { read_directions: true, play_music: true };
const song: PracticeCard = {
    uid: 'music:1',
    type: 'music',
    parts: [],
    spoken: '',
    music: { id: 1, title: 'Avond', duration_ms: 1000, tag: 'x' },
};
const direction: PracticeCard = {
    uid: 'r',
    type: 'direction',
    parts: [],
    spoken: 'Maria loopt weg.',
};
const cards = [
    direction,
    line('1', 'Antoon', 'Hidde'),
    line('2', 'Maria'),
    line('3', 'Bakker'),
    line('4', 'Antoon'),
    line('5', 'Maria'),
];
const short = (...args: Parameters<typeof stepsOf>) =>
    stepsOf(...args).map(({ card, kind }) => `${card} ${kind}`);

describe('practice', () => {
    it('plays every line when listening', () => {
        expect(short(cards, 'listen', plain)).toEqual([
            '1 play',
            '2 play',
            '3 play',
            '4 play',
            '5 play',
        ]);
        expect(short(cards, 'listen', reading)[0]).toBe('0 play');
        expect(short(cards, 'read', reading)).toEqual([]);
    });

    it('waits at the own lines', () => {
        expect(short(cards, 'partner', plain, '3')).toEqual([
            '3 play',
            '4 play',
            '5 wait',
        ]);
    });

    it('gives only the cue before an own line', () => {
        expect(short(cards, 'cue', reading)).toEqual([
            '1 cue',
            '2 wait',
            '4 cue',
            '5 wait',
        ]);
        expect(short([line('1', 'Maria')], 'cue', plain)).toEqual(['0 wait']);
    });

    it('plays the music in its place, but not between cues', () => {
        const all = [cards[1], song, cards[2], song];
        expect(short(all, 'listen', plain)).toHaveLength(4);
        expect(short(all, 'partner', plain)).toEqual([
            '0 play',
            '1 play',
            '2 wait',
            '3 play',
        ]);
        expect(short(all, 'cue', plain)).toEqual(['0 cue', '2 wait']);
        expect(short(all, 'listen', { ...plain, play_music: false })).toEqual([
            '0 play',
            '2 play',
        ]);

        // The scene counts at its last line, not after the music.
        const steps = stepsOf(all, 'listen', plain);
        expect([0, 1, 2, 3].map((at) => isPastLines(all, steps, at))).toEqual([
            false,
            false,
            false,
            true,
        ]);
        expect(isPastLines([song], stepsOf([song], 'listen', plain), 0)).toBe(
            false,
        );
    });

    it('counts lines, and with cues only the own ones', () => {
        const partner = stepsOf(cards, 'partner', reading);
        expect(progressAt(cards, 'partner', partner, 2)).toEqual({
            number: 2,
            total: 5,
        });

        const cue = stepsOf(cards, 'cue', plain);
        expect(progressAt(cards, 'cue', cue, 2)).toEqual({
            number: 2,
            total: 2,
        });
    });

    it('repeats what sounded last', () => {
        const steps = stepsOf(cards, 'partner', plain);
        expect(repeatFrom(steps, 1)).toBe(0);
        expect(repeatFrom(steps, 2)).toBe(2);
    });

    it('starts a cue after the breath closest to it', () => {
        const levels = [
            ...Array<number>(180).fill(1),
            ...Array<number>(40).fill(0),
            ...Array<number>(80).fill(1),
        ];
        expect(cueStart(levels, 0.3)).toBeCloseTo(2.15);
        // Nothing to go by: a bit before the guess.
        expect(cueStart(Array<number>(300).fill(1), 0.5)).toBeCloseTo(1.3);
        expect(cueShare('… mee?', 'Kom je mee?')).toBeCloseTo(4 / 11);
    });

    it('names the voices of the others', () => {
        expect(
            voicesIn(cards).map(({ speaker, label }) => [speaker, label]),
        ).toEqual([
            ['Antoon', 'Opname van Hidde, 1 regel computerstem'],
            ['Bakker', 'Computerstem'],
        ]);
    });

    it('gives characters a voice of their own with one or two voices', () => {
        const all = [0, 1, 2, 3].map((index) =>
            JSON.stringify(voiceIndex(index, 2)),
        );
        expect(new Set(all).size).toBe(4);
        expect(voiceIndex(0, 1)).not.toEqual(voiceIndex(1, 1));
    });

    it('keeps the script on the device where it has a voice', () => {
        const own = { lang: 'nl-NL', localService: true };
        const online = { lang: 'nl_BE', localService: false };
        const english = { lang: 'en-GB', localService: true };
        expect(deviceVoices([online, english, own], 'nl')).toEqual([own]);
        expect(deviceVoices([online, english], 'nl')).toEqual([online]);
    });

    it('forgets a bookmark that no longer fits', () => {
        expect(readBookmark('nonsense', cards)).toEqual({
            mode: 'partner',
            start: null,
            at: null,
            known: {},
        });
        expect(
            readBookmark(
                '{"mode":"cue","start":"9","at":"3","known":{"2":true,"9":true}}',
                cards,
            ),
        ).toEqual({ mode: 'cue', start: null, at: '3', known: { 2: true } });
        expect(readBookmark('{"mode":"cue"}', [direction]).mode).toBe('listen');
    });

    it('says when it was without a time', () => {
        const now = new Date('2026-12-08T09:00');
        expect(formatRecentDay('2026-12-08', now)).toBe('vandaag');
        expect(formatRecentDay('2026-12-06', now)).toBe('zondag');
        expect(formatRecentDay('2026-12-01', now)).toBe('1 dec');
    });
});
