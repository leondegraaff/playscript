import type { CSSProperties } from 'react';
import { Toaster as Sonner } from 'sonner';
import { useAppearance } from '@/hooks/use-appearance';
import { useFlashToast } from '@/hooks/use-flash-toast';

export function Toaster() {
    const appearance = useAppearance();

    useFlashToast();

    return (
        <Sonner
            theme={appearance}
            position="top-center"
            style={
                {
                    '--normal-bg': 'var(--color-surface)',
                    '--normal-text': 'var(--color-ink)',
                    '--normal-border': 'var(--color-line)',
                } as CSSProperties
            }
        />
    );
}
