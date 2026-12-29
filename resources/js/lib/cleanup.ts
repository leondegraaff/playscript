export type CleanupAudience = 'members' | 'everyone' | 'last';

export type CleanupJob = {
    id: number;
    title: string;
    destination: string | null;
    extra: string | null;
    audience: CleanupAudience;
    members: number[];
    is_done: boolean;
};

export type CleanupPerson = {
    id: number;
    display_name: string;
    /** Called for that evening, and not cancelled. */
    is_here: boolean;
    has_cancelled: boolean;
};

/** Who still has nothing to do. What everybody does is not a job of one's own. */
export function divide(jobs: CleanupJob[], people: CleanupPerson[]) {
    const counts = new Map<number, number>();

    for (const id of jobs.flatMap(({ members }) => members)) {
        counts.set(id, (counts.get(id) ?? 0) + 1);
    }

    const here = people.filter(({ is_here }) => is_here);

    return {
        counts,
        free: here.filter(({ id }) => !counts.has(id)),
        busy: here.filter(({ id }) => counts.has(id)),
        others: people.filter(({ is_here }) => !is_here),
    };
}

export const hasNobody = ({ audience, members }: CleanupJob) =>
    audience === 'members' && members.length === 0;

/** A job on a shared list, as one member sees it. */
export type SharedJob = Omit<CleanupJob, 'members'> & {
    is_mine: boolean;
    /** Joined in, and may leave again. */
    is_helping: boolean;
    names: string[];
};

/** The parts of the shared list, in the order of who can do something. */
export function shareOut(jobs: SharedJob[]) {
    const others = jobs.filter(
        ({ audience, is_mine }) => audience === 'members' && !is_mine,
    );

    return {
        own: jobs.filter(({ is_mine }) => is_mine),
        together: jobs.filter(({ audience }) => audience === 'everyone'),
        // Where the fewest people are comes first.
        help: others
            .filter(({ is_done }) => !is_done)
            .toSorted((a, b) => a.names.length - b.names.length),
        last: jobs.filter(({ audience }) => audience === 'last'),
        finished: others.filter(({ is_done }) => is_done),
    };
}
