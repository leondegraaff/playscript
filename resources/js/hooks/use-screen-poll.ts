import { usePoll } from '@inertiajs/react';
import { useState } from 'react';

/**
 * Asks again and again, on a screen that nobody sits at. Without an answer the
 * last picture stays; the page can say so with `isLost`.
 */
export function useScreenPoll(
    every: number,
    only?: string[],
): { isLost: boolean } {
    const [isLost, setIsLost] = useState(false);
    const lose = () => {
        setIsLost(true);

        return false;
    };

    usePoll(
        every,
        {
            ...(only && { only }),
            showProgress: false,
            onSuccess: () => setIsLost(false),
            onNetworkError: lose,
            onHttpException: lose,
        },
        { keepAlive: true },
    );

    return { isLost };
}
