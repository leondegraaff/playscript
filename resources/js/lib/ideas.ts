import type { Idea, IdeaStack } from '@/types';

/** Where an idea can be. Without a stack it is new. */
export type Place = { stack_id: number | null; is_parked: boolean };

export const newPlace: Place = { stack_id: null, is_parked: false };
export const parkedPlace: Place = { stack_id: null, is_parked: true };

export const placeOf = ({ stack_id, is_parked }: Idea): Place => ({
    stack_id: is_parked ? null : stack_id,
    is_parked,
});

export const isSame = (one: Place, other: Place): boolean =>
    one.is_parked === other.is_parked && one.stack_id === other.stack_id;

export const ideasIn = (ideas: Idea[], place: Place): Idea[] =>
    ideas.filter((idea) => isSame(placeOf(idea), place));

/** The idea to put it in front of to move it one up or down; null is last. */
export function neighbour(
    ideas: Idea[],
    id: number,
    by: -1 | 1,
): number | null {
    const index = ideas.findIndex((idea) => idea.id === id);

    return ideas[by === -1 ? index - 1 : index + 2]?.id ?? null;
}

/** The address as someone reads it. */
export const shortUrl = (url: string): string =>
    url.replace(/^https?:\/\/(www\.)?/i, '').replace(/\/$/, '');

/** A few words to know an idea by. */
export function ideaName({ text, url }: Pick<Idea, 'text' | 'url'>): string {
    const words = (text ?? (url && shortUrl(url)) ?? '').split('\n')[0];

    return words.length > 40 ? `${words.slice(0, 40).trimEnd()}…` : words;
}

/** Every pile on the board, by the name that people see. */
export const placesOn = (
    stacks: IdeaStack[],
    names: { fresh: string; parked: string },
): { name: string; place: Place }[] => [
    { name: names.fresh, place: newPlace },
    ...stacks.map(({ id, name }) => ({
        name,
        place: { stack_id: id, is_parked: false },
    })),
    { name: names.parked, place: parkedPlace },
];
