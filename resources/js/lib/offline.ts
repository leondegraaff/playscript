import { useSyncExternalStore } from 'react';
import type { Page } from '@inertiajs/core';
import { getJson, RequestError } from '@/editor/request';
import {
    bundle as bundleOf,
    index as overview,
    offline,
} from '@/routes/productions/practice';
import type {
    OfflineBundle,
    OfflineScene,
    OfflineSettings,
    StoredScene,
} from '@/types';

/*
 * The downloaded scenes, in the cache of the browser. The service worker
 * (public/sw.js) shows them when there is no connection. Each scene has a
 * cache of its own, with the page, the sounds and what it is. Another holds
 * what all of them need: the scripts of the tool and the two pages around the
 * scenes. Everything belongs to one person, and goes when that one logs out.
 */
const PREFIX = 'offline/';
const SHELL = `${PREFIX}shell`;
const META = '/offline-scene';
const HOME = '/offline-home';
const TEMPLATE = '/offline-template';
const OWNER = 'offline-owner';
const SETTINGS = 'offline-settings';
/** How many files are fetched at the same time. */
const AT_ONCE = 4;
/** How long before asking again what is new. */
const ASK_MS = 10 * 60 * 1000;

const cacheOf = (production: string, scene: number) =>
    `${PREFIX}${production}/${scene}`;

export const canStore = () =>
    'caches' in window && 'serviceWorker' in navigator;

export class TooLittleSpace extends Error {}

type State = {
    /** Null until the browser told what it has. */
    stored: StoredScene[] | null;
    /** How much of a scene is in, from 0 to 1. */
    busy: Record<number, number>;
};

let state: State = { stored: null, busy: {} };
let askedAt = 0;
/** Goes up when everything is cleared: what was still under way stops. */
let round = 0;
const listeners = new Set<() => void>();

function change(part: Partial<State>): void {
    state = { ...state, ...part };
    listeners.forEach((listener) => listener());
}

export const useOfflineState = () =>
    useSyncExternalStore(
        (listener) => {
            listeners.add(listener);

            return () => listeners.delete(listener);
        },
        () => state,
    );

/** The kind of connection, where the browser tells. */
function connection(): string | undefined {
    return (navigator as { connection?: { type?: string } }).connection?.type;
}

export const knowsConnection = () => connection() !== undefined;

/** An iPhone does not tell whether it is on wifi: then nothing goes by itself. */
export function readSettings(): OfflineSettings {
    const standard = { wifi_only: true, is_automatic: knowsConnection() };

    try {
        return {
            ...standard,
            ...(JSON.parse(
                window.localStorage.getItem(SETTINGS) ?? '{}',
            ) as Partial<OfflineSettings>),
        };
    } catch {
        return standard;
    }
}

export const saveSettings = (settings: OfflineSettings) =>
    window.localStorage.setItem(SETTINGS, JSON.stringify(settings));

export const mayDownload = (
    { wifi_only }: OfflineSettings,
    type = connection(),
) => !wifi_only || type !== 'cellular';

async function readStored(): Promise<StoredScene[]> {
    const names = (await caches.keys()).filter(
        (name) => name.startsWith(PREFIX) && name !== SHELL,
    );
    const scenes = await Promise.all(
        names.map(async (name) => {
            const meta = await (await caches.open(name)).match(META);

            return meta ? ((await meta.json()) as StoredScene) : null;
        }),
    );

    return scenes.filter((scene) => scene !== null);
}

export const refresh = async () => change({ stored: await readStored() });

/** Everything that was downloaded, of every production. */
export async function clearAll(): Promise<void> {
    round++;
    window.localStorage.removeItem(OWNER);

    if ('caches' in window) {
        const names = await caches.keys();
        await Promise.all(
            names
                .filter((name) => name.startsWith(PREFIX))
                .map((name) => caches.delete(name)),
        );
    }

    change({ stored: [], busy: {} });
}

const text = (body: string, type = 'text/plain') =>
    new Response(body, { headers: { 'Content-Type': type } });

/** A page as the browser gets it, taken apart. */
export function takeApart(html: string): { page: Page; template: string } {
    const found =
        /(<script data-page="app" type="application\/json">)([\s\S]*?)(<\/script>)/.exec(
            html,
        );

    if (!found) {
        throw new Error('no page');
    }

    return {
        page: JSON.parse(found[2]) as Page,
        template: html.replace(
            found[0],
            () => `${found[1]}__PAGE__${found[3]}`,
        ),
    };
}

async function fetchPage(url: string) {
    const response = await fetch(url, { headers: { Accept: 'text/html' } });

    // To the login page, for one.
    if (!response.ok || response.redirected) {
        throw new RequestError(response.ok ? 401 : response.status, '');
    }

    return takeApart(await response.text());
}

async function fetchFile(url: string): Promise<Response> {
    const response = await fetch(url);

    if (!response.ok || response.redirected) {
        throw new RequestError(response.status, '');
    }

    // Without the headers that say not to keep it.
    return new Response(await response.blob(), {
        headers: {
            'Content-Type': response.headers.get('Content-Type') ?? '',
        },
    });
}

/** Fetches some at a time, and tells after each. */
async function fetchAll(
    urls: string[],
    onEach: () => void = () => {},
): Promise<Map<string, Response>> {
    const files = new Map<string, Response>();
    const open = [...urls];

    await Promise.all(
        Array.from({ length: AT_ONCE }, async () => {
            for (let url = open.shift(); url; url = open.shift()) {
                files.set(url, await fetchFile(url));
                onEach();
            }
        }),
    );

    return files;
}

const pathsIn = async (cache: Cache) =>
    (await cache.keys()).map(({ url }) => {
        const { pathname, search } = new URL(url);

        return pathname + search;
    });

/** Puts away what all the scenes of a production need. */
async function storeShell(production: string): Promise<Page> {
    const now = round;
    const [list, scenes] = await Promise.all([
        fetchPage(offline.url(production)),
        fetchPage(overview.url(production)),
    ]);
    const files = list.page.props.files as string[];
    const cache = await caches.open(SHELL);
    const known = await pathsIn(cache);
    const fresh = await fetchAll(files.filter((url) => !known.includes(url)));

    if (now !== round) {
        await caches.delete(SHELL);

        throw new Error('stopped');
    }

    for (const [url, file] of fresh) {
        await cache.put(url, file);
    }

    await cache.put(TEMPLATE, text(list.template, 'text/html'));
    await cache.put(HOME, text(offline.url(production)));
    await cache.put(offline.url(production), text(JSON.stringify(list.page)));
    await cache.put(
        overview.url(production),
        text(JSON.stringify(scenes.page)),
    );

    // The scripts of before the last update of the tool.
    await Promise.all(
        known
            .filter((url) => url.startsWith('/build/') && !files.includes(url))
            .map((url) => cache.delete(url)),
    );

    if (now !== round) {
        await caches.delete(SHELL);
    }

    return list.page;
}

/** Puts a scene on this device, or brings it up to date. */
export async function download(
    user: number,
    production: string,
    scene: number,
    shell?: Page,
): Promise<void> {
    if (scene in state.busy) {
        return;
    }

    await claim(user);
    window.localStorage.setItem(OWNER, String(user));
    const now = round;
    const report = (share: number) =>
        now === round && change({ busy: { ...state.busy, [scene]: share } });
    report(0);

    try {
        await navigator.serviceWorker.register('/sw.js');
        // So that the browser does not clear it when it runs short.
        void navigator.storage?.persist?.();

        const list = shell ?? (await storeShell(production));
        const bundle = await getJson<OfflineBundle>(
            bundleOf.url({ production, scene }),
        );
        const name = cacheOf(production, scene);
        const known = (await caches.has(name))
            ? await pathsIn(await caches.open(name))
            : [];
        const wanted = bundle.files
            .map(({ url }) => url)
            .filter((url) => !known.includes(url));
        let done = 0;
        const files = await fetchAll(wanted, () =>
            report(++done / wanted.length),
        );
        const {
            name: app,
            auth,
            productions,
            currentProduction,
            errors,
        } = list.props;
        const page: Page = {
            ...list,
            component: 'productions/practice/scene',
            url: bundle.url,
            props: {
                name: app,
                auth,
                productions,
                currentProduction,
                errors,
                ...bundle.props,
            },
        };
        const stored: StoredScene = {
            id: scene,
            production,
            version: bundle.version,
            revision: bundle.props.revision,
            size: bundle.size,
        };

        if (now !== round) {
            return;
        }

        const cache = await caches.open(name);

        for (const [url, file] of files) {
            await cache.put(url, file);
        }

        await cache.put(bundle.url, text(JSON.stringify(page)));
        await prune(cache, bundle);
        // Last: a scene without this is not there.
        await cache.put(META, text(JSON.stringify(stored)));

        // Someone logged out while this was being written.
        if (now !== round) {
            await caches.delete(name);
        }
    } catch (error) {
        if (now !== round) {
            return;
        }

        throw error instanceof DOMException &&
            error.name === 'QuotaExceededError'
            ? new TooLittleSpace()
            : error;
    } finally {
        if (now === round) {
            const { [scene]: _, ...busy } = state.busy;
            change({ stored: await readStored(), busy });
        }
    }
}

/** Takes away the sounds that are not of the scene any more. */
async function prune(cache: Cache, { files, url }: OfflineBundle) {
    const keep = [META, url, ...files.map((file) => file.url)];
    const old = (await pathsIn(cache)).filter((path) => !keep.includes(path));

    await Promise.all(old.map((path) => cache.delete(path)));
}

/** Nothing of this may be left for someone else. */
export async function claim(user: number): Promise<void> {
    if (
        canStore() &&
        window.localStorage.getItem(OWNER) !== String(user) &&
        (await caches.keys()).some((name) => name.startsWith(PREFIX))
    ) {
        await clearAll();
    }
}

/**
 * Asks what is new. A recording that was removed or replaced also goes from
 * this device, even when the scene itself is only updated on request.
 */
export async function sync(
    user: number,
    productions: string[],
    current: string | null,
): Promise<void> {
    if (!canStore()) {
        return;
    }

    await claim(user);

    for (const { production, id } of await readStored()) {
        if (!productions.includes(production)) {
            await caches.delete(cacheOf(production, id));
        }
    }

    await refresh();
    const mine = (state.stored ?? []).filter(
        ({ production }) => production === current,
    );

    if (
        current === null ||
        mine.length === 0 ||
        Date.now() - askedAt < ASK_MS
    ) {
        return;
    }

    const settings = readSettings();
    // Not over a phone line: then only what has to go, goes.
    const list = mayDownload(settings)
        ? await storeShell(current)
        : (await fetchPage(offline.url(current))).page;
    askedAt = Date.now();
    const scenes = list.props.scenes as OfflineScene[];

    for (const stored of mine) {
        const scene = scenes.find(({ id }) => id === stored.id);

        if (!scene) {
            await caches.delete(cacheOf(current, stored.id));
        } else if (scene.version !== stored.version) {
            if (settings.is_automatic && mayDownload(settings)) {
                await download(user, current, stored.id, list);
            } else {
                await prune(
                    await caches.open(cacheOf(current, stored.id)),
                    await getJson<OfflineBundle>(
                        bundleOf.url({ production: current, scene: stored.id }),
                    ),
                );
            }
        }
    }

    await refresh();
}

/** Whatever was asked before, ask again. */
export const askAgain = () => {
    askedAt = 0;
};
