import type { BlockData } from './blocks';
import { blockKey } from './blocks';

/**
 * How the text on this screen and on the server become equal again. The
 * server stores whole paragraphs; nobody's words may get lost on the way.
 */

type Known = { version: number; key: string };

/** What the server had at the last answer. */
export type SyncState = {
    since: number;
    known: Map<string, Known>;
    order: string[];
};

export type Changes = {
    upserts: (BlockData & { base: number | null })[];
    places: { uid: string; after: string | null; before: string | null }[];
    deletes: { uid: string; base: number }[];
};

export type ServerText = {
    version: number;
    order: string[];
    blocks: (BlockData & { version: number })[];
    refused?: string[];
};

export type Merged = {
    state: SyncState;
    blocks: BlockData[];
    /** Refused paragraphs that continue under a new uid, next to the current one. */
    copies: { from: string; to: string }[];
};

export const emptyState: SyncState = {
    since: 0,
    known: new Map(),
    order: [],
};

const sameOrder = (a: string[], b: string[]) =>
    a.length === b.length && a.every((uid, index) => uid === b[index]);

const only = (order: string[], uids: { has: (uid: string) => boolean }) =>
    order.filter((uid) => uids.has(uid));

/** What the server has to do to get the local text. */
export function changesSince(state: SyncState, local: BlockData[]): Changes {
    const uids = local.map(({ uid }) => uid);
    const here = new Set(uids);
    const there = new Set(state.order);

    // Everything between the first and the last difference is placed again.
    const [mine, theirs] = [only(uids, there), only(state.order, here)];
    const differs = (uid: string, index: number) => uid !== theirs[index];
    const first = mine.findIndex(differs);
    const last = mine.findLastIndex(differs);
    const loose = new Set([
        ...(first < 0 ? [] : mine.slice(first, last + 1)),
        ...uids.filter((uid) => !there.has(uid)),
    ]);

    return {
        upserts: local
            .filter(
                (block) => state.known.get(block.uid)?.key !== blockKey(block),
            )
            .map((block) => ({
                ...block,
                base: state.known.get(block.uid)?.version ?? null,
            })),
        places: uids.flatMap((uid, index) =>
            loose.has(uid)
                ? [
                      {
                          uid,
                          after: uids[index - 1] ?? null,
                          before:
                              uids
                                  .slice(index + 1)
                                  .find((other) => !loose.has(other)) ?? null,
                      },
                  ]
                : [],
        ),
        deletes: [...state.known]
            .filter(([uid]) => !here.has(uid))
            .map(([uid, { version }]) => ({ uid, base: version })),
    };
}

export const isEmpty = ({ upserts, places, deletes }: Changes) =>
    upserts.length + places.length + deletes.length === 0;

/**
 * Puts the answer of the server into the local text. `sent` is the local text
 * at the moment of asking; what was typed after that stays.
 */
export function merge(
    state: SyncState,
    sent: BlockData[],
    local: BlockData[],
    server: ServerText,
    newUid: () => string,
): Merged {
    const sentBlocks = new Map(sent.map((block) => [block.uid, block]));
    const localBlocks = new Map(local.map((block) => [block.uid, block]));
    const answers = new Map(server.blocks.map((block) => [block.uid, block]));
    const refused = new Set(server.refused);
    const known = new Map(state.known);
    const result = new Map<string, BlockData>();
    const copies: Merged['copies'] = [];
    const copyOf = new Map<string, BlockData>();

    const learn = (block: BlockData & { version: number }) =>
        known.set(block.uid, {
            version: block.version,
            key: blockKey(block),
        });

    for (const uid of server.order) {
        const answer = answers.get(uid);
        const mine = localBlocks.get(uid);
        const before = sentBlocks.get(uid);
        const old = state.known.get(uid);

        if (!answer) {
            // Unchanged there. Absent here means removed after asking.
            if (mine) {
                result.set(uid, mine);
            }
        } else if (refused.has(uid)) {
            learn(answer);
            result.set(uid, strip(answer));

            if (mine && blockKey(mine) !== blockKey(answer)) {
                const copy = { ...mine, uid: newUid() };
                copies.push({ from: uid, to: copy.uid });
                copyOf.set(uid, copy);
            }
        } else if (mine) {
            const wasSent = before && blockKey(before) !== old?.key;

            if (before && blockKey(mine) === blockKey(before)) {
                learn(answer);
                result.set(uid, strip(answer));
            } else {
                // Typed on. If the answer is someone else's work the old
                // version stays the base, so that saving is refused.
                if (wasSent) {
                    learn(answer);
                }

                result.set(uid, mine);
            }
        } else if (before) {
            // Removed after asking; the next save sends that.
            if (blockKey(before) !== old?.key) {
                learn(answer);
            }
        } else {
            learn(answer);
            result.set(uid, strip(answer));
        }
    }

    const there = new Set(server.order);

    for (const block of local) {
        if (there.has(block.uid)) {
            continue;
        }

        const old = state.known.get(block.uid);
        known.delete(block.uid);

        // Removed by someone else, unless there is something new in it.
        if (old?.key !== blockKey(block)) {
            result.set(block.uid, block);
        }
    }

    for (const uid of state.known.keys()) {
        if (!there.has(uid)) {
            known.delete(uid);
        }
    }

    const order = weave(
        server.order,
        sent.map(({ uid }) => uid),
        local.map(({ uid }) => uid),
        result,
    );

    return {
        state: { since: server.version, known, order: server.order },
        blocks: order.flatMap((uid) => {
            const copy = copyOf.get(uid);

            return [result.get(uid)!, ...(copy ? [copy] : [])];
        }),
        copies,
    };
}

/** The order of the server, with local paragraphs behind their predecessor. */
function weave(
    server: string[],
    sent: string[],
    local: string[],
    result: Map<string, BlockData>,
): string[] {
    const [inSent, inLocal] = [new Set(sent), new Set(local)];
    const isMoved = !sameOrder(only(local, inSent), only(sent, inLocal));
    const [base, extra] = isMoved ? [local, server] : [server, local];

    const order = only(base, result);
    const placed = new Set(order);
    let previous: string | null = null;

    for (const uid of extra) {
        if (!result.has(uid)) {
            continue;
        }

        if (!placed.has(uid)) {
            order.splice(
                previous === null ? 0 : order.indexOf(previous) + 1,
                0,
                uid,
            );
            placed.add(uid);
        }

        previous = uid;
    }

    return order;
}

function strip(block: BlockData & { version: number }): BlockData {
    const { version: _, ...data } = block;

    return data;
}
