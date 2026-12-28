import { useState } from 'react';
import { toast } from 'sonner';
import { t } from '@/lib/i18n';

/** Without https a browser has no clipboard; the user gets a message then. */
export function useClipboard(): [
    string | null,
    (text: string) => Promise<void>,
] {
    const [copied, setCopied] = useState<string | null>(null);

    const copy = async (text: string): Promise<void> => {
        try {
            await navigator.clipboard.writeText(text);
            setCopied(text);
            toast.success(t('common.copied'));
        } catch {
            setCopied(null);
            toast.error(t('common.copy_failed'));
        }
    };

    return [copied, copy];
}
