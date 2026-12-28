import type { Character, Generation } from '@/types';

/**
 * The places to cast: a lead has one per generation, others one for the whole
 * play. A casting that no longer fits, for instance after a change of kind,
 * keeps its place so that nobody disappears from view.
 */
export function castingPlaces(
    { kind, castings }: Pick<Character, 'kind' | 'castings'>,
    generations: Generation[],
): (Generation | null)[] {
    const perGeneration = kind === 'lead' && generations.length > 0;
    const isCast = (id: number | null) =>
        castings.some(({ generation_id }) => generation_id === id);

    return [
        ...(!perGeneration || isCast(null) ? [null] : []),
        ...generations.filter(({ id }) => perGeneration || isCast(id)),
    ];
}

/** Everyone with more than one character, with the names. */
export function doubleRoles<M extends { id: number }>(
    characters: Pick<Character, 'name' | 'castings'>[],
    members: M[],
): { member: M; names: string[] }[] {
    return members
        .map((member) => ({
            member,
            names: characters
                .filter(({ castings }) =>
                    castings.some(({ member_id }) => member_id === member.id),
                )
                .map(({ name }) => name),
        }))
        .filter(({ names }) => names.length > 1);
}
