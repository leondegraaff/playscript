export class RequestError extends Error {
    constructor(
        readonly status: number,
        message: string,
    ) {
        super(message);
    }

    /** The session ended, or the right to write was taken away. */
    get isSignedOut(): boolean {
        return [401, 403, 419].includes(this.status);
    }
}

function csrfToken(): string {
    const value = document.cookie
        .split('; ')
        .find((cookie) => cookie.startsWith('XSRF-TOKEN='))
        ?.slice('XSRF-TOKEN='.length);

    return decodeURIComponent(value ?? '');
}

/** With `keepalive` the request survives leaving the page. */
export async function postJson<T>(
    url: string,
    data: unknown,
    { keepalive = false, method = 'POST' } = {},
): Promise<T> {
    const body = JSON.stringify(data);

    return request<T>(url, {
        method,
        // Browsers refuse to keep more than 64 kB alive.
        keepalive: keepalive && new Blob([body]).size < 60_000,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': csrfToken(),
        },
        body,
    });
}

export const getJson = <T>(url: string) =>
    request<T>(url, { headers: { Accept: 'application/json' } });

async function request<T>(url: string, init: RequestInit): Promise<T> {
    const response = await fetch(url, init);

    if (!response.ok) {
        const answer = (await response.json().catch(() => ({}))) as {
            message?: string;
        };

        throw new RequestError(response.status, answer.message ?? '');
    }

    return (await response.json()) as T;
}
