import { Share2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useClipboard } from '@/hooks/use-clipboard';
import { t } from '@/lib/i18n';

/** The share sheet of a phone; elsewhere the text is copied. */
export function useShare(): (text: string) => Promise<void> {
    const [, copy] = useClipboard();

    return async (text) => {
        if (
            'share' in navigator &&
            window.matchMedia('(pointer: coarse)').matches
        ) {
            try {
                await navigator.share({ text });

                return;
            } catch (error) {
                if (error instanceof Error && error.name === 'AbortError') {
                    return;
                }
            }
        }

        await copy(text);
    };
}

export default function ShareButton({ text }: { text: string }) {
    const share = useShare();

    return (
        <Button variant="outline" onClick={() => void share(text)}>
            <Share2 aria-hidden="true" />
            {t('common.share')}
        </Button>
    );
}
