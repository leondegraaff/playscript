import { router } from '@inertiajs/react';
import { useRef, useState } from 'react';
import { toast } from 'sonner';
import { t } from '@/lib/i18n';
import { store } from '@/routes/productions/ideas';

/**
 * Sends ideas one after the other, so that someone can type faster than the
 * server answers. What is refused comes back through `onRefused`.
 */
export function useIdeaQueue(
    production: string,
    onRefused: (text: string) => void,
) {
    const queue = useRef<{ text: string; photo?: File }[]>([]);
    const [waiting, setWaiting] = useState<string[]>([]);
    const show = () => setWaiting(queue.current.map(({ text }) => text));

    const send = () => {
        const [next] = queue.current;

        if (!next) {
            return;
        }

        let isSaved = false;
        router.post(store(production), next, {
            async: true,
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                isSaved = true;
            },
            onError: (errors) => toast.error(Object.values(errors)[0]),
            onHttpException: () => {
                toast.error(t('common.something_went_wrong'));

                return false;
            },
            onNetworkError: () => {
                toast.error(t('common.no_connection'));

                return false;
            },
            onFinish: () => {
                queue.current.shift();
                show();

                if (!isSaved) {
                    onRefused(next.text);
                }

                send();
            },
        });
    };

    return {
        /** From old to new. */
        waiting,
        add: (text: string, photo?: File) => {
            queue.current.push({ text, ...(photo && { photo }) });
            show();

            if (queue.current.length === 1) {
                send();
            }
        },
    };
}
