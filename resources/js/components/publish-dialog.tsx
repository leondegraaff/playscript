import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { t } from '@/lib/i18n';
import { dayLabel } from '@/lib/planning';
import { publish } from '@/routes/productions/planning/events';
import type { EventRow } from '@/types';

export const publishEvents = (production: string, events: number[]) =>
    router.post(
        publish.url(production),
        { events },
        {
            preserveScroll: true,
            onError: () => toast.error(t('common.something_went_wrong')),
        },
    );

/** Publishes the drafts that stay ticked, all at once. */
export default function PublishDialog({
    production,
    drafts,
}: {
    production: string;
    drafts: EventRow[];
}) {
    const [left, setLeft] = useState<number[]>([]);
    const chosen = drafts
        .map(({ id }) => id)
        .filter((id) => !left.includes(id));

    return (
        <Dialog onOpenChange={() => setLeft([])}>
            <DialogTrigger asChild>
                <Button variant="outline">{t('event.publish')}</Button>
            </DialogTrigger>
            <DialogContent aria-describedby={undefined}>
                <DialogTitle>{t('publish.title')}</DialogTitle>
                <ul className="max-h-96 divide-y-1 divide-soft overflow-y-auto">
                    {drafts.map(({ id, date, kind, label }) => (
                        <li key={id}>
                            <label className="flex min-h-11 items-center gap-3 py-2">
                                <Checkbox
                                    checked={!left.includes(id)}
                                    onCheckedChange={(isChecked) =>
                                        setLeft(
                                            isChecked
                                                ? left.filter(
                                                      (each) => each !== id,
                                                  )
                                                : [...left, id],
                                        )
                                    }
                                />
                                <span>
                                    <strong>{dayLabel(date)}</strong>
                                    {` · ${t(`event_kind.${kind}`)} · ${label}`}
                                </span>
                            </label>
                        </li>
                    ))}
                </ul>
                <DialogFooter>
                    <DialogClose asChild>
                        <Button variant="outline">{t('common.cancel')}</Button>
                    </DialogClose>
                    <DialogClose asChild>
                        <Button
                            disabled={chosen.length === 0}
                            onClick={() => publishEvents(production, chosen)}
                        >
                            {chosen.length === 1
                                ? t('publish.one')
                                : t('publish.many', { count: chosen.length })}
                        </Button>
                    </DialogClose>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
