import type { Candidate } from '@/types';

export type CastingSort = 'name' | 'rehearsals' | 'performances' | 'together';

export const castingSorts: CastingSort[] = [
    'name',
    'rehearsals',
    'performances',
    'together',
];

/** Null when there is nothing to count. */
const valueOf = (candidate: Candidate, sort: CastingSort): number | null => {
    if (sort === 'name') {
        return 0;
    }

    if (sort === 'together') {
        const { together } = candidate;

        return together && together.scene !== '' ? together.count : null;
    }

    return candidate[sort]?.yes ?? null;
};

/**
 * Those who replied in the chosen order, where the same number is by name.
 * The others stay apart: no reply is not 'cannot'.
 */
export function castingLists(candidates: Candidate[], sort: CastingSort) {
    const of = (reply: Candidate['reply']) =>
        candidates.filter((candidate) => candidate.reply === reply);

    return {
        // Without a round nobody was asked, and there is just the list.
        shown: [...of('given'), ...of(null)].sort(
            (a, b) => (valueOf(b, sort) ?? -1) - (valueOf(a, sort) ?? -1),
        ),
        noReply: of('none'),
        notAsked: of('not_asked'),
    };
}
