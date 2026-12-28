import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Select } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { release, take } from '@/routes/productions/planning/events/slots';
import type { Fitting } from '@/types';

/** The times of a fitting: to choose one, or to divide them. */
export default function FittingSlots({
    place,
    fitting,
}: {
    place: { production: string; event: number };
    fitting: Fitting;
}) {
    const { slots, waiting, can_choose, can_assign } = fitting;
    const hasOwn = slots.some(({ is_own }) => is_own);
    const options = {
        preserveScroll: true,
        onError: ({ slot }: Record<string, string>) =>
            toast.error(slot ?? t('common.something_went_wrong')),
    };

    return (
        <section className="grid gap-2">
            {fitting.bring_along && (
                <p className="rounded-lg border bg-surface p-4 font-semibold">
                    {t('fitting.bring', { what: fitting.bring_along })}
                </p>
            )}
            <ul aria-label={t('fitting.slots')} className="grid gap-2">
                {slots.map(({ id, start_time, name, is_own }) => {
                    const slot = { ...place, slot: id };
                    const isFree = name === null;

                    return (
                        <li
                            key={id}
                            className={cn(
                                'flex min-h-14 flex-wrap items-center gap-x-4 gap-y-2 rounded-lg border px-4 py-1.5',
                                is_own
                                    ? 'border-2 border-green-bright bg-tint font-semibold'
                                    : isFree
                                      ? 'bg-surface'
                                      : 'border-1 border-soft text-muted',
                            )}
                        >
                            <span className="font-bold">{start_time}</span>
                            <span className="mr-auto">
                                {is_own
                                    ? t('fitting.own')
                                    : (name ?? t('fitting.free'))}
                            </span>
                            {isFree && can_assign && waiting.length > 0 && (
                                <Select
                                    aria-label={t('fitting.assign_at', {
                                        time: start_time,
                                    })}
                                    className="w-auto"
                                    value=""
                                    onChange={({ target }) =>
                                        router.put(
                                            take.url(slot),
                                            { member_id: Number(target.value) },
                                            options,
                                        )
                                    }
                                >
                                    <option value="" disabled>
                                        {t('fitting.assign')}
                                    </option>
                                    {waiting.map((member) => (
                                        <option
                                            key={member.id}
                                            value={member.id}
                                        >
                                            {member.name}
                                        </option>
                                    ))}
                                </Select>
                            )}
                            {isFree && can_choose && (
                                <Button
                                    variant="outline"
                                    aria-label={`${t(hasOwn ? 'fitting.move' : 'fitting.choose')} ${start_time}`}
                                    onClick={() =>
                                        router.put(take.url(slot), {}, options)
                                    }
                                >
                                    {t(
                                        hasOwn
                                            ? 'fitting.move'
                                            : 'fitting.choose',
                                    )}
                                </Button>
                            )}
                            {!isFree &&
                                (can_assign || (is_own && can_choose)) && (
                                    <Button
                                        variant="outline"
                                        aria-label={`${t('fitting.release')} ${start_time}`}
                                        onClick={() =>
                                            router.delete(
                                                release.url(slot),
                                                options,
                                            )
                                        }
                                    >
                                        {t('fitting.release')}
                                    </Button>
                                )}
                        </li>
                    );
                })}
            </ul>
        </section>
    );
}
