import { useCallback, useEffect, useRef, useState } from 'react';

/** Plays one sound at a time. */
export function useSound(onError: () => void) {
    const [isPlaying, setIsPlaying] = useState(false);
    const audio = useRef<HTMLAudioElement | null>(null);

    const stop = useCallback(() => {
        audio.current?.pause();
        audio.current = null;
        setIsPlaying(false);
    }, []);

    useEffect(() => stop, [stop]);

    const play = (url: string) => {
        stop();
        const sound = new Audio(url);
        audio.current = sound;
        sound.addEventListener('ended', stop);
        setIsPlaying(true);
        sound.play().catch(() => {
            // Pausing before it started also ends up here.
            if (audio.current === sound) {
                stop();
                onError();
            }
        });
    };

    return { isPlaying, play, stop };
}
