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
    /^(aanwezig|accessoires|achtung|act|acte|acto|akt|also|anwesend|atención|attention|attenzione|atto|beispiel|beispielsweise|beleuchtung|bijvoorbeeld|blackout|buio|bühnenbild|curtain|decor|deel|domanda|donc|dus|décor|einde|ejemplo|end|ende|escena|escenografía|esempio|exemple|fin|final|fine|for example|frage|geluid|heure|hinweis|hora|iluminación|in short|kortom|kurz|let op|licht|lieu|lighting|lights|locatie|location|luce|luces|luci|lugar|lumière|luogo|luz|music|musica|musik|musique|muziek|música|nb|noir|noot|nota|note|oggetti di scena|ora|ort|oscuro|par exemple|part|parte|partie|per esempio|por ejemplo|pregunta|present|presentes|presenti|props|présents|ps|question|rekwisieten|remarque|requisiten|rideau|sc[eè]ne|scena|scenografia|scène|set|sipario|so|son|sonido|sound|suono|szene|teil|telón|tempo|temps|tiempo|tijd|time|ton|utilería|vorhang|vraag|zeit|éclairage)( \d+\w?)?$/;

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
