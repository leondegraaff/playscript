/** What this browser can do with push messages. */
export type PushSupport = 'available' | 'install' | 'none';

export type Device = {
    userAgent: string;
    maxTouchPoints: number;
    isStandalone: boolean;
    hasPush: boolean;
};

/** On an iPhone push only works once the tool is on the home screen. */
export function supportOf({
    userAgent,
    maxTouchPoints,
    isStandalone,
    hasPush,
}: Device): PushSupport {
    const isApple =
        /iPhone|iPad|iPod/.test(userAgent) ||
        // An iPad says that it is a Mac.
        (userAgent.includes('Macintosh') && maxTouchPoints > 1);

    if (isApple && !isStandalone) {
        return 'install';
    }

    return hasPush ? 'available' : 'none';
}

export const pushSupport = (): PushSupport =>
    supportOf({
        userAgent: navigator.userAgent,
        maxTouchPoints: navigator.maxTouchPoints,
        isStandalone: window.matchMedia('(display-mode: standalone)').matches,
        hasPush:
            'serviceWorker' in navigator &&
            'PushManager' in window &&
            'Notification' in window,
    });

/** The key as the browser wants it. */
export function bytesOf(key: string): Uint8Array<ArrayBuffer> {
    const base64 = key.replace(/-/g, '+').replace(/_/g, '/');
    const text = atob(base64.padEnd(Math.ceil(base64.length / 4) * 4, '='));
    const bytes = new Uint8Array(text.length);

    for (let index = 0; index < text.length; index++) {
        bytes[index] = text.charCodeAt(index);
    }

    return bytes;
}

export async function currentSubscription(): Promise<PushSubscription | null> {
    const registration = await navigator.serviceWorker.getRegistration('/');

    return (await registration?.pushManager.getSubscription()) ?? null;
}

export type NewSubscription = {
    endpoint: string;
    public_key: string;
    auth_token: string;
};

/** Null when the reader does not allow it. */
export async function subscribe(key: string): Promise<NewSubscription | null> {
    if ((await Notification.requestPermission()) !== 'granted') {
        return null;
    }

    await navigator.serviceWorker.register('/sw.js');
    const { pushManager } = await navigator.serviceWorker.ready;
    // One that was made with other keys does not work any more.
    await (await pushManager.getSubscription())?.unsubscribe();
    const { endpoint, keys } = (
        await pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: bytesOf(key),
        })
    ).toJSON();

    return {
        endpoint: endpoint ?? '',
        public_key: keys?.p256dh ?? '',
        auth_token: keys?.auth ?? '',
    };
}
