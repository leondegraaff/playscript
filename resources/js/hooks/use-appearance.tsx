import { usePage } from '@inertiajs/react';
import { useEffect, useSyncExternalStore } from 'react';

export type Appearance = 'light' | 'dark' | 'system';

const listeners = new Set<() => void>();

const subscribe = (callback: () => void) => {
    listeners.add(callback);

    return () => listeners.delete(callback);
};

/** The server renders data-theme; without it the system decides. */
const current = (): Appearance =>
    (document.documentElement.dataset.theme as Appearance | undefined) ??
    'system';

export function applyAppearance(appearance: Appearance): void {
    if (appearance === 'system') {
        delete document.documentElement.dataset.theme;
    } else {
        document.documentElement.dataset.theme = appearance;
    }

    // Keeps the choice on pages before login.
    document.cookie = `appearance=${appearance};path=/;max-age=31536000;SameSite=Lax`;
    listeners.forEach((listener) => listener());
}

export function useAppearance(): Appearance {
    return useSyncExternalStore(subscribe, current, () => 'system');
}

/** Logging in does not reload the page, so the theme has to follow. */
export function useAccountAppearance(): void {
    const appearance = usePage().props.auth.user?.appearance;

    useEffect(() => {
        if (appearance) {
            applyAppearance(appearance);
        }
    }, [appearance]);
}
