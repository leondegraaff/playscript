import { postJson, RequestError } from '@/editor/request';
import {
    finish,
    settings as saveSettings,
} from '@/routes/productions/practice';
import type { PracticeSettings } from '@/types';

/** How often a scene was practised without a connection, and the last day. */
export type Count = {
    production: string;
    scene: number;
    /** The one that was practised: of an older one it does not count. */
    revision: number | null;
    times: number;
    on: string;
};

type Queue = {
    counts: Count[];
    settings: { production: string; values: PracticeSettings } | null;
};

const keyOf = (user: number) => `practice-queue:${user}`;

export const isSame = (a: Count, b: Count) =>
    a.production === b.production &&
    a.scene === b.scene &&
    a.revision === b.revision;

/** One entry for a scene: no list of when someone practised. */
export function addCount(counts: Count[], count: Count): Count[] {
    const known = counts.find((each) => isSame(each, count));

    return [
        ...counts.filter((each) => each !== known),
        { ...count, times: count.times + (known?.times ?? 0) },
    ];
}

/** What is left after these were sent; more may have come in meanwhile. */
export const subtractCount = (counts: Count[], sent: Count): Count[] =>
    counts.flatMap((each) => {
        const times = each.times - (isSame(each, sent) ? sent.times : 0);

        return times > 0 ? [{ ...each, times }] : [];
    });

/** The day on the clock of this device. */
export function today(now = new Date()): string {
    const two = (number: number) => String(number).padStart(2, '0');

    return `${now.getFullYear()}-${two(now.getMonth() + 1)}-${two(now.getDate())}`;
}

function read(user: number): Queue {
    try {
        return {
            counts: [],
            settings: null,
            ...(JSON.parse(
                window.localStorage.getItem(keyOf(user)) ?? '{}',
            ) as Partial<Queue>),
        };
    } catch {
        return { counts: [], settings: null };
    }
}

function write(user: number, queue: Queue): void {
    if (queue.counts.length === 0 && queue.settings === null) {
        window.localStorage.removeItem(keyOf(user));
    } else {
        window.localStorage.setItem(keyOf(user), JSON.stringify(queue));
    }
}

export function queueCount(user: number, count: Count): void {
    const queue = read(user);
    write(user, { ...queue, counts: addCount(queue.counts, count) });
}

export const queueSettings = (
    user: number,
    production: string,
    values: PracticeSettings,
) => write(user, { ...read(user), settings: { production, values } });

export const dropSettings = (user: number) =>
    write(user, { ...read(user), settings: null });

export const queuedSettings = (user: number): PracticeSettings | null =>
    read(user).settings?.values ?? null;

export const queuedCounts = (user: number, production: string): Count[] =>
    read(user).counts.filter((count) => count.production === production);

/** Whether it is of no use to send this again. */
const isRefused = (error: unknown) =>
    error instanceof RequestError && [403, 404, 422].includes(error.status);

/** Whether there was no answer at all. */
export const isUnreachable = (error: unknown) =>
    !(error instanceof RequestError) || [502, 503, 504].includes(error.status);

/** Sends what was kept. Not in two tabs at once: then it would count twice. */
export async function sendQueue(user: number): Promise<void> {
    const send = async () => {
        for (const count of read(user).counts) {
            const { production, scene, times, on, revision } = count;

            try {
                await postJson(finish.url({ production, scene }), {
                    times,
                    on,
                    revision: revision ?? 0,
                });
            } catch (error) {
                if (!isRefused(error)) {
                    return;
                }
            }

            const queue = read(user);
            write(user, {
                ...queue,
                counts: subtractCount(queue.counts, count),
            });
        }

        const { settings } = read(user);

        if (settings) {
            try {
                await postJson(
                    saveSettings.url(settings.production),
                    settings.values,
                    { method: 'PUT' },
                );
            } catch (error) {
                if (!isRefused(error)) {
                    return;
                }
            }

            dropSettings(user);
        }
    };

    await ('locks' in navigator
        ? navigator.locks.request('practice-queue', send)
        : send());
}
