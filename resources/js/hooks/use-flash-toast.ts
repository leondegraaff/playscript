import { router } from '@inertiajs/react';
import { useEffect } from 'react';
import { toast } from 'sonner';
import { t } from '@/lib/i18n';
import { planVisit } from '@/lib/visits';
import type { FlashToast } from '@/types/ui';

/** Long enough to read it and change your mind. */
const UNDO_MS = 10_000;

export function useFlashToast(): void {
    useEffect(() => {
        return router.on('flash', (event) => {
            const flash = (event as CustomEvent).detail?.flash;
            const data = flash?.toast as FlashToast | undefined;

            if (!data) {
                return;
            }

            const { undo } = data;

            toast[data.type](
                data.message,
                undo
                    ? {
                          duration: UNDO_MS,
                          action: {
                              label: t('common.undo'),
                              onClick: () => router.delete(undo, planVisit),
                          },
                      }
                    : undefined,
            );
        });
    }, []);
}
