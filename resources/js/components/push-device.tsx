import { router } from '@inertiajs/react';
import { Share, SquarePlus } from 'lucide-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Switch } from '@/components/ui/switch';
import { t } from '@/lib/i18n';
import { currentSubscription, pushSupport, subscribe } from '@/lib/push';
import type { PushSupport } from '@/lib/push';
import { destroy, store } from '@/routes/push';

export type Push = {
    /** The public key of the server. */
    key: string;
    /** The devices of the reader. */
    endpoints: string[];
};

const failed = () => {
    toast.error(t('common.something_went_wrong'));
};

/** Messages on the device in hand. */
export default function PushDevice({ push }: { push: Push }) {
    // Known in the browser only.
    const [support, setSupport] = useState<PushSupport>('none');
    const [endpoint, setEndpoint] = useState<string | null>(null);
    const [isBusy, setIsBusy] = useState(false);

    useEffect(() => {
        const found = pushSupport();
        setSupport(found);

        if (found === 'available') {
            currentSubscription()
                .then((subscription) =>
                    setEndpoint(subscription?.endpoint ?? null),
                )
                .catch(() => setEndpoint(null));
        }
    }, []);

    if (support === 'none') {
        return null;
    }

    const turnOn = async () => {
        const subscription = await subscribe(push.key);

        if (subscription === null) {
            toast.error(t('push.blocked'));

            return;
        }

        router.post(store.url(), subscription, {
            preserveScroll: true,
            onSuccess: () => setEndpoint(subscription.endpoint),
            onError: failed,
        });
    };

    const turnOff = async () => {
        await (await currentSubscription())?.unsubscribe();
        setEndpoint(null);

        if (endpoint !== null) {
            router.delete(destroy.url(), {
                data: { endpoint },
                preserveScroll: true,
                onError: failed,
            });
        }
    };

    return (
        <section className="flex items-center justify-between gap-4 rounded-lg border bg-surface px-4 py-2">
            <h2 className="font-semibold">{t('push.device')}</h2>
            {support === 'install' ? (
                <Dialog>
                    <DialogTrigger asChild>
                        <Button variant="outline">{t('push.install')}</Button>
                    </DialogTrigger>
                    <DialogContent aria-describedby={undefined}>
                        <DialogTitle>{t('push.install')}</DialogTitle>
                        <ol className="grid gap-2">
                            <li className="flex min-h-11 items-center gap-3">
                                <Share aria-hidden="true" />
                                {t('push.share')}
                            </li>
                            <li className="flex min-h-11 items-center gap-3">
                                <SquarePlus aria-hidden="true" />
                                {t('push.install')}
                            </li>
                        </ol>
                    </DialogContent>
                </Dialog>
            ) : (
                <Switch
                    label={t('push.device')}
                    checked={
                        endpoint !== null && push.endpoints.includes(endpoint)
                    }
                    disabled={isBusy}
                    onCheckedChange={(isOn) => {
                        setIsBusy(true);
                        (isOn ? turnOn() : turnOff())
                            .catch(failed)
                            .finally(() => setIsBusy(false));
                    }}
                />
            )}
        </section>
    );
}
