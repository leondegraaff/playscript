import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const REST_MS = 3000;

/** Only there when someone moves the mouse, or comes to it with the keys. */
export default function FullscreenButton() {
    const [isAwake, setIsAwake] = useState(false);
    const [isFull, setIsFull] = useState(false);

    useEffect(() => {
        let timer: ReturnType<typeof setTimeout>;
        const wake = () => {
            setIsAwake(true);
            clearTimeout(timer);
            timer = setTimeout(() => setIsAwake(false), REST_MS);
        };
        const change = () => setIsFull(document.fullscreenElement !== null);
        window.addEventListener('pointermove', wake);
        document.addEventListener('fullscreenchange', change);

        return () => {
            clearTimeout(timer);
            window.removeEventListener('pointermove', wake);
            document.removeEventListener('fullscreenchange', change);
        };
    }, []);

    // Also where it is not possible, as in the browser of a phone.
    if (isFull || !document.fullscreenEnabled) {
        return null;
    }

    return (
        <Button
            variant="outline"
            onClick={() =>
                void document.documentElement
                    .requestFullscreen()
                    .catch(() => undefined)
            }
            className={cn(
                'fixed right-4 bottom-4 z-10 focus-visible:opacity-100',
                !isAwake && 'opacity-0',
            )}
        >
            {t('display.fullscreen')}
        </Button>
    );
}
