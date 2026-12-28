import type { Speaker } from './speakers';
import { speakerKey } from './speakers';

export type UnknownName = { name: string; count: number };

/** What to do with a name, as the value of a select. */
export type SpeakerChoice =
    | 'later'
    | 'new'
    | 'plain'
    | `character:${number}`
    | `name:${string}`;

export type ChoiceRequest = {
    speaker: string;
    character_id?: number;
    alias_of?: string;
    is_plain?: boolean;
};

/** Two lists of names as one, in the order of the first. */
export function mergeNames(...lists: UnknownName[][]): UnknownName[] {
    const names = new Map<string, UnknownName>();

    for (const { name, count } of lists.flat()) {
        const key = speakerKey(name);
        const known = names.get(key);
        names.set(key, {
            name: known?.name ?? name,
            count: (known?.count ?? 0) + count,
        });
    }

    return [...names.values()];
}

/**
 * Who a name may be short for, like 'Cas' for Cassander. Not more than a guess:
 * 'Anna' and Annabel are two people.
 */
export function likelyAlias(
    { name }: UnknownName,
    names: UnknownName[],
    speakers: Speaker[],
): SpeakerChoice | null {
    const key = speakerKey(name);
    const isShortFor = (word: string) =>
        key.length > 2 &&
        !speakerKey(word).includes(' ') &&
        speakerKey(word) !== key &&
        speakerKey(word).startsWith(key);
    const speaker = speakers.find((each) =>
        [each.name, ...each.aliases].some(isShortFor),
    );
    const other = names.find((each) => isShortFor(each.name));

    return speaker
        ? `character:${speaker.id}`
        : other
          ? `name:${other.name}`
          : null;
}

/** An alias of a name that itself becomes no character is no choice. */
export function toRequest(
    names: UnknownName[],
    choices: Map<string, SpeakerChoice>,
): ChoiceRequest[] {
    return names.flatMap(({ name }): ChoiceRequest[] => {
        const choice = choices.get(name) ?? 'later';

        if (choice === 'new') {
            return [{ speaker: name }];
        }

        if (choice === 'plain') {
            return [{ speaker: name, is_plain: true }];
        }

        if (choice.startsWith('character:')) {
            return [{ speaker: name, character_id: Number(choice.slice(10)) }];
        }

        const target = choice.startsWith('name:') ? choice.slice(5) : null;

        return target && choices.get(target) === 'new'
            ? [{ speaker: name, alias_of: target }]
            : [];
    });
}
