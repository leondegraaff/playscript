/*
 * Shows push messages and opens what they are about. Without a connection it
 * also shows the scenes that someone downloaded; resources/js/lib/offline.ts
 * puts those in the cache and keeps them up to date. As long as there is a
 * connection the server answers, so that it decides who may see what.
 */
const PREFIX = 'offline/';
const SOUND =
    /^\/productions\/[^/]+\/(recordings\/\d+\/audio|practice\/clips\/\d+|music\/\d+\/recording)$/;
/** On a bad connection the device does not wait for ever. */
const PAGE_MS = 8000;
const SOUND_MS = 4000;
/** After a sound that did not come, the next ones do not wait either. */
const REST_MS = 30000;

let restUntil = 0;

self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) =>
    event.waitUntil(self.clients.claim()),
);

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    if (url.origin !== self.location.origin) {
        return;
    }

    // Whoever logs out leaves nothing behind, whichever page it was.
    if (request.method === 'POST' && url.pathname === '/logout') {
        event.waitUntil(clear());
    }

    if (request.method !== 'GET') {
        return;
    }

    if (/^\/(build\/|favicon\.svg$)/.test(url.pathname)) {
        event.respondWith(built(request));
    } else if (SOUND.test(url.pathname)) {
        event.respondWith(sound(request));
    } else if (
        request.mode === 'navigate' ||
        (request.headers.has('X-Inertia') &&
            !request.headers.has('X-Inertia-Partial-Data'))
    ) {
        event.respondWith(page(request, url));
    }
});

async function clear() {
    const names = await caches.keys();

    await Promise.all(
        names
            .filter((name) => name.startsWith(PREFIX))
            .map((name) => caches.delete(name)),
    );
}

const find = (key) => caches.match(key, { ignoreVary: true });

/** The answer of the server; an error when it takes too long. */
function online(request, ms) {
    return new Promise((resolve, reject) => {
        const timer = setTimeout(() => reject(new Error('timeout')), ms);

        fetch(request)
            .then(resolve, reject)
            .finally(() => clearTimeout(timer));
    });
}

/** The names of these files change with what is in them. */
const built = async (request) => (await find(request.url)) ?? fetch(request);

async function sound(request) {
    const kept = await find(request.url);

    if (!kept) {
        return fetch(request);
    }

    if (Date.now() > restUntil) {
        try {
            return await online(request, SOUND_MS);
        } catch {
            restUntil = Date.now() + REST_MS;
        }
    }

    return part(kept, request.headers.get('Range'));
}

/** Safari only plays a file that it can ask for in parts. */
async function part(response, range) {
    const asked = /^bytes=(\d+)-(\d*)$/.exec(range ?? '');

    if (!asked) {
        return response;
    }

    const data = await response.blob();
    const start = Number(asked[1]);
    const end = Math.min(
        asked[2] === '' ? Infinity : Number(asked[2]),
        data.size - 1,
    );

    if (start > end) {
        return new Response(null, {
            status: 416,
            headers: { 'Content-Range': `bytes */${data.size}` },
        });
    }

    return new Response(data.slice(start, end + 1), {
        status: 206,
        headers: {
            'Accept-Ranges': 'bytes',
            'Content-Length': String(end - start + 1),
            'Content-Range': `bytes ${start}-${end}/${data.size}`,
            'Content-Type': 'audio/mp4',
        },
    });
}

async function page(request, url) {
    const kept = await find(url.pathname);
    const home = await find('/offline-home');

    if (!kept && !home) {
        return fetch(request);
    }

    let answer = null;

    try {
        answer = await online(request, PAGE_MS);

        // Something in front of the server says that it is gone.
        if (![502, 503, 504].includes(answer.status)) {
            return answer;
        }
    } catch (error) {
        if (!kept && request.mode !== 'navigate') {
            throw error;
        }
    }

    if (kept) {
        const data = await kept.text();

        return request.mode === 'navigate' ? document(data) : inertia(data);
    }

    if (request.mode !== 'navigate') {
        return answer;
    }

    return home
        ? Response.redirect(await home.text())
        : (answer ?? Response.error());
}

const inertia = (data) =>
    new Response(data, {
        headers: {
            'Content-Type': 'application/json',
            'X-Inertia': 'true',
            Vary: 'X-Inertia',
        },
    });

async function document(data) {
    const template = await (await find('/offline-template')).text();

    return new Response(
        template.replace('__PAGE__', () => data.replaceAll('<', '\\u003c')),
        { headers: { 'Content-Type': 'text/html; charset=utf-8' } },
    );
}

self.addEventListener('push', (event) => {
    const { title, body, url } = event.data.json();

    event.waitUntil(
        self.registration.showNotification(title, {
            body,
            icon: '/icon-192.png',
            data: { url },
        }),
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const url = new URL(event.notification.data.url, self.location.origin);

    event.waitUntil(
        (async () => {
            const windows = await self.clients.matchAll({ type: 'window' });
            const open = windows.find((each) => each.url === url.href);

            await (open ? open.focus() : self.clients.openWindow(url.href));
        })(),
    );
});
