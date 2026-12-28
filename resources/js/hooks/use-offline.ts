import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import { askAgain, sync } from '@/lib/offline';
import { sendQueue } from '@/lib/offline-queue';

/** Keeps what is on this device in step with the server, on every page. */
export function useOffline(): void {
    const { props, url, component } = usePage();
    const user = props.auth.user?.id;
    const productions = props.productions.map(({ slug }) => slug).join('/');
    const current = props.currentProduction?.can.practice
        ? props.currentProduction.slug
        : null;

    useEffect(() => {
        if (user === undefined) {
            return;
        }

        // This page says what is new, so that has to be right.
        if (component === 'productions/practice/offline') {
            askAgain();
        }

        // Without a connection this comes to nothing; the next time it does.
        const run = () => {
            sendQueue(user)
                .then(() => sync(user, productions.split('/'), current))
                .catch(() => {});
        };
        run();
        window.addEventListener('online', run);

        return () => window.removeEventListener('online', run);
    }, [user, productions, current, url, component]);
}
