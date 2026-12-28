import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import ConfirmDialog from '@/components/confirm-dialog';
import { Button } from '@/components/ui/button';
import { useClipboard } from '@/hooks/use-clipboard';
import { googleCalendar, webcal } from '@/lib/calendar';
import { t } from '@/lib/i18n';
import { destroy, store } from '@/routes/productions/planning/calendar';

const options = {
    preserveScroll: true,
    preserveState: true,
    onError: () => toast.error(t('common.something_went_wrong')),
};

export const connectCalendar = (production: string) =>
    router.post(store.url(production), {}, options);

/** The own schedule in a calendar app, and the way to end that. */
export default function CalendarLink({
    production,
    url,
}: {
    production: string;
    url: string | null;
}) {
    const [, copy] = useClipboard();
    const [isRenewing, setIsRenewing] = useState(false);

    if (url === null) {
        return (
            <Button
                variant="outline"
                className="justify-self-start"
                onClick={() => connectCalendar(production)}
            >
                {t('calendar.connect')}
            </Button>
        );
    }

    return (
        <div className="grid gap-2 sm:grid-cols-2">
            <Button variant="outline" asChild>
                <a href={webcal(url)}>{t('calendar.open')}</a>
            </Button>
            <Button variant="outline" asChild>
                <a href={googleCalendar(url)} target="_blank" rel="noreferrer">
                    {t('calendar.google')}
                </a>
            </Button>
            <Button variant="outline" onClick={() => void copy(url)}>
                {t('calendar.copy')}
            </Button>
            <Button variant="outline" onClick={() => setIsRenewing(true)}>
                {t('calendar.renew')}
            </Button>
            <Button
                variant="ghost"
                onClick={() => router.delete(destroy.url(production), options)}
            >
                {t('calendar.disconnect')}
            </Button>
            <ConfirmDialog
                title={t('calendar.renew_title')}
                description={t('calendar.renew_text')}
                open={isRenewing}
                onOpenChange={setIsRenewing}
                confirmLabel={t('calendar.renew')}
                onConfirm={() => connectCalendar(production)}
            />
        </div>
    );
}
