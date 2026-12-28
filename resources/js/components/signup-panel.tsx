import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { longDayLabel } from '@/lib/planning';
import {
    signup as signupRoute,
    withdraw,
} from '@/routes/productions/planning/events';
import type { DayPart, Signup } from '@/types';

/** Who helps on a build day, what has to be done, and the own place. */
export default function SignupPanel({
    place,
    signup,
}: {
    place: { production: string; event: number };
    signup: Signup;
}) {
    const [part, setPart] = useState<DayPart>(signup.own_part ?? 'whole');
    const { needed, helpers, tasks, parts, own_part } = signup;
    const left = needed === null ? null : Math.max(needed - helpers.length, 0);
    const options = {
        preserveScroll: true,
        onError: ({ part_of_day }: Record<string, string>) =>
            toast.error(part_of_day ?? t('common.something_went_wrong')),
    };

    return (
        <>
            <section className="grid gap-2 rounded-lg border bg-surface p-4">
                <div className="flex flex-wrap justify-between gap-x-4">
                    <h2 className="font-bold">
                        {needed === null
                            ? t('signup.helpers', { count: helpers.length })
                            : t('signup.helpers_of', {
                                  count: helpers.length,
                                  total: needed,
                              })}
                    </h2>
                    {left !== null && (
                        <p className="text-muted">
                            {left === 0
                                ? t('signup.full')
                                : t('signup.left', { count: left })}
                        </p>
                    )}
                </div>
                {needed !== null && (
                    <div className="h-1.5 overflow-hidden rounded-pill bg-soft">
                        <div
                            className="h-full bg-green-bright"
                            style={{
                                width: `${Math.min(helpers.length / needed, 1) * 100}%`,
                            }}
                        />
                    </div>
                )}
                {signup.deadline && (
                    <p className="text-muted">
                        {t('signup.until', {
                            date: longDayLabel(signup.deadline),
                        })}
                    </p>
                )}
            </section>

            {tasks.length > 0 && (
                <section className="rounded-lg border bg-surface p-4">
                    <h2 className="font-bold">{t('signup.tasks')}</h2>
                    <ul className="list-disc pl-5">
                        {tasks.map(({ id, title, url }) => (
                            <li key={id} className="py-1">
                                {url ? (
                                    <TextLink href={url}>{title}</TextLink>
                                ) : (
                                    title
                                )}
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            {signup.can_sign_up && (
                <section className="grid gap-3 rounded-lg border bg-surface p-4">
                    <div
                        role="group"
                        aria-label={t('signup.part')}
                        className="grid grid-cols-3 gap-1"
                    >
                        {parts.map(({ key, label }) => (
                            <Button
                                key={key}
                                variant={part === key ? 'chosen' : 'outline'}
                                aria-pressed={part === key}
                                className="px-2"
                                onClick={() => setPart(key)}
                            >
                                {label}
                            </Button>
                        ))}
                    </div>
                    {(own_part === null || own_part !== part) && (
                        <Button
                            onClick={() =>
                                router.put(
                                    signupRoute.url(place),
                                    { part_of_day: part },
                                    options,
                                )
                            }
                        >
                            {t(
                                own_part === null
                                    ? 'signup.help'
                                    : 'signup.change',
                            )}
                        </Button>
                    )}
                    {signup.can_withdraw && (
                        <Button
                            variant="outline"
                            onClick={() =>
                                router.delete(withdraw.url(place), options)
                            }
                        >
                            {t('signup.withdraw')}
                        </Button>
                    )}
                </section>
            )}
        </>
    );
}

export function Helpers({ helpers }: Pick<Signup, 'helpers'>) {
    return (
        <section className="rounded-lg border bg-surface p-4">
            <h2 className="font-bold">{t('signup.who')}</h2>
            {helpers.length === 0 ? (
                <p className="text-muted">{t('event.no_people')}</p>
            ) : (
                <ul className="divide-y-1 divide-soft">
                    {helpers.map(({ id, name, part }) => (
                        <li
                            key={id}
                            className="flex justify-between gap-4 py-3"
                        >
                            <span className="font-semibold">{name}</span>
                            <span className="text-muted">{part}</span>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
