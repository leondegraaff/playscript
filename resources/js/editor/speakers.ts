export type Speaker = { id: number; name: string; aliases: string[] };

/** Character ids per name and alias, by speakerKey(). */
export type SpeakerIndex = Map<string, number>;

export type RecognizedSpeaker = {
    /** The name as typed. */
    speaker: string;
    /** How many characters it takes, with the colon and the space. */
    length: number;
    /** Null when nobody has this name yet. */
    characterId: number | null;
};

/** Words that often come before a colon in a script without speaking. */
const NOT_SPEAKERS =
    /^(aanwezig|bijvoorbeeld|decor|deel|dus|einde|geluid|kortom|let op|licht|locatie|muziek|nb|noot|ps|rekwisieten|sc[eè]ne|tijd|vraag)( \d+\w?)?$/;

/** The form in which names are compared, as in SpeakerNames::key(). */
export function speakerKey(name: string): string {
    return name.trim().replace(/\s+/g, ' ').toLowerCase();
}

export function speakerIndex(speakers: Speaker[]): SpeakerIndex {
    return new Map(
        speakers.flatMap(({ id, name, aliases }) =>
            [name, ...aliases].map((word) => [speakerKey(word), id] as const),
        ),
    );
}

/**
 * Splits 'Cas: Welke trein?' after the colon, whoever Cas is. A colon between
 * digits is a time.
 */
export function speakerPrefix(
    line: string,
): Pick<RecognizedSpeaker, 'speaker' | 'length'> | null {
    // Google Docs leaves invisible spaces around the name.
    const match = /^\s*([^:,\n]{1,60}):(?!(?<=\d:)\d)(?:\u200b|[^\S\n])*/.exec(
        line,
    );
    const speaker = match?.[1].replace(/[\s\u200b]+/g, ' ').trim();

    return match && speaker ? { speaker, length: match[0].length } : null;
}

/**
 * Whether an unknown word before a colon reads as a name: 'Cas', 'Vader
 * Marilou', 'Klant 2', 'Anna en Famke', but not 'Nog uitzoeken'.
 */
function looksLikeName(speaker: string): boolean {
    const words = speaker.split(' ');
    const isCapitalized = (word: string) => /^\p{Lu}/u.test(word);

    return (
        words.length <= 4 &&
        /^[\p{L}\d .'’&/-]+$/u.test(speaker) &&
        isCapitalized(words[0]) &&
        !NOT_SPEAKERS.test(speakerKey(speaker)) &&
        (/ \d+$/.test(speaker) ||
            words.every(
                (word) =>
                    isCapitalized(word) ||
                    /^\d+$/.test(word) ||
                    /^(en|van|de|der|den|&)$/.test(word),
            ))
    );
}

/** Who speaks this line, or null when it is no dialogue. */
export function recognizeSpeaker(
    line: string,
    index: SpeakerIndex,
): RecognizedSpeaker | null {
    const prefix = speakerPrefix(line);

    if (!prefix) {
        return null;
    }

    const characterId = index.get(speakerKey(prefix.speaker)) ?? null;

    return characterId !== null || looksLikeName(prefix.speaker)
        ? { ...prefix, characterId }
        : null;
}

/** The character an unknown name most likely stands for. */
export function suggestSpeaker(
    name: string,
    speakers: Speaker[],
): Speaker | null {
    const key = speakerKey(name);

    if (key.length < 2) {
        return null;
    }

    const words = speakers.flatMap((speaker) =>
        [speaker.name, ...speaker.aliases].map((word) => ({
            speaker,
            word: speakerKey(word),
        })),
    );

    return (
        (
            words.find(
                ({ word }) => word.startsWith(key) || key.startsWith(word),
            ) ??
            words.find(({ word }) => word.includes(key)) ??
            words.find(({ word }) => key.length > 3 && distance(word, key) <= 2)
        )?.speaker ?? null
    );
}

/** The number of letters to change to get from one word to the other. */
function distance(a: string, b: string): number {
    let row = Array.from({ length: b.length + 1 }, (_, index) => index);

    for (let i = 1; i <= a.length; i++) {
        const next = [i];

        for (let j = 1; j <= b.length; j++) {
            next[j] = Math.min(
                row[j] + 1,
                next[j - 1] + 1,
                row[j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1),
            );
        }

        row = next;
    }

    return row[b.length];
}
