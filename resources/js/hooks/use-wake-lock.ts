import { useEffect } from 'react';

/** Keeps the screen on: one that goes to sleep is of no use here. */
export function useWakeLock(): void {
    useEffect(() => {
        let lock: WakeLockSentinel | undefined;
        const stayAwake = () => {
            if (document.visibilityState === 'visible') {
                void navigator.wakeLock
                    ?.request('screen')
                    .then((sentinel) => (lock = sentinel))
                    .catch(() => undefined);
            }
        };
        stayAwake();
        document.addEventListener('visibilitychange', stayAwake);

        return () => {
            document.removeEventListener('visibilitychange', stayAwake);
            void lock?.release();
        };
    }, []);
}
