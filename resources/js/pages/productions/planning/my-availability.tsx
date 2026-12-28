import { router, usePage } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import Field from '@/components/field';
import FormDialog from '@/components/form-dialog';
import PlanningPage from '@/components/planning-page';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { dayLabel, longDayLabel } from '@/lib/planning';
import { cn } from '@/lib/utils';
import { answer as answerRoute, confirm } from '@/routes/productions/planning';
import * as absenceRoutes from '@/routes/productions/planning/absences';
import type { Answer, CandidateDate } from '@/types';

type OwnDate = CandidateDate & { is_away: boolean; answer: Answer };

type Round = {
    id: number;
    title: string;
    deadline: string;
    is_for_casting: boolean;
    is_confirmed: boolean;
    dates: OwnDate[];
};

type Absence = {
    id: number;
    from_date: string;
    until_date: string;
    note: string | null;
};

const chosen = { yes: 'default', maybe: 'chosen', no: 'refused' } as const;

const options = {
    preserveScroll: true,
    preserveState: true,
    onError: (errors: Record<string, string>) =>
        toast.error(
            Object.values(errors)[0] ?? t('common.something_went_wrong'),
        ),
};

export default function MyAvailability({
    rounds,
    absences,
}: {
    rounds: Round[];
    absences: Absence[];
}) {
    const production = usePage().props.currentProduction;

    if (!production) {
        return null;
    }

    const { slug } = production;
    const firstOpen = rounds.find(({ is_confirmed }) => !is_confirmed);

    return (
        <PlanningPage title={t('availability.mine')}>
            <div className="mx-auto grid w-full max-w-xl gap-4">
                <h2 className="text-lg font-bold">{t('availability.mine')}</h2>

                <FormDialog
                    title={t('absence.add')}
                    form={absenceRoutes.store.form(slug)}
                    trigger={
                        <Button
                            variant="outline"
                            className="w-full border-dashed border-line"
                        >
                            <Plus aria-hidden="true" />
                            {t('absence.add')}
                        </Button>
                    }
                    fields={(errors) => (
                        <>
                            {(['from', 'until'] as const).map((side) => (
                                <Field
                                    key={side}
                                    name={`${side}_date`}
                                    label={t(`absence.${side}`)}
                                    error={errors[`${side}_date`]}
                                >
                                    <Input
                                        id={`${side}_date`}
                                        name={`${side}_date`}
                                        type="date"
                                        required
                                    />
                                </Field>
                            ))}
                            <Field
                                name="note"
                                label={t('absence.note')}
                                error={errors.note}
                            >
                                <Input id="note" name="note" maxLength={255} />
                            </Field>
                        </>
                    )}
                />

                {absences.length > 0 && (
                    <ul className="divide-y-1 divide-soft rounded-lg border bg-surface">
                        {absences.map((absence) => {
                            const period = `${dayLabel(absence.from_date)} - ${dayLabel(absence.until_date)}`;

                            return (
                                <li
                                    key={absence.id}
                                    className="flex min-h-14 items-center gap-3 pl-4"
                                >
                                    <div className="min-w-0 flex-1 py-2">
                                        <p className="font-semibold">
                                            {`${t('absence.title')} · ${period}`}
                                        </p>
                                        {absence.note && (
                                            <p className="text-small break-words text-muted">
                                                {absence.note}
                                            </p>
                                        )}
                                    </div>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label={t('absence.remove', {
                                            period,
                                        })}
                                        onClick={() =>
                                            router.delete(
                                                absenceRoutes.destroy({
                                                    production: slug,
                                                    absence: absence.id,
                                                }),
                                                options,
                                            )
                                        }
                                    >
                                        <Trash2 aria-hidden="true" />
                                    </Button>
                                </li>
                            );
                        })}
                    </ul>
                )}

                {rounds.length === 0 && (
                    <p className="text-muted">{t('availability.none_open')}</p>
                )}
                {rounds.map((round) => (
                    <section key={round.id} className="grid gap-3">
                        <div>
                            <h3 className="font-bold">{round.title}</h3>
                            <p className="text-small text-muted">
                                {round.is_confirmed
                                    ? t('availability.confirmed')
                                    : t('availability.confirm_before', {
                                          date: longDayLabel(
                                              round.deadline,
                                          ).toLowerCase(),
                                      })}
                            </p>
                            {round.is_for_casting && (
                                <p className="mt-1 font-semibold">
                                    {t('round.counts_for_casting')}
                                </p>
                            )}
                        </div>
                        <ul className="grid gap-2">
                            {round.dates.map((date) => (
                                <DateRow
                                    key={date.id}
                                    production={slug}
                                    date={date}
                                />
                            ))}
                        </ul>
                        {!round.is_confirmed && (
                            <Button
                                variant={
                                    round === firstOpen ? 'default' : 'outline'
                                }
                                className="sticky bottom-20 min-h-13 md:bottom-4"
                                onClick={() =>
                                    router.post(
                                        confirm({
                                            production: slug,
                                            availabilityRound: round.id,
                                        }),
                                        {},
                                        options,
                                    )
                                }
                            >
                                {t('availability.confirm')}
                            </Button>
                        )}
                    </section>
                ))}
            </div>
        </PlanningPage>
    );
}

function DateRow({ production, date }: { production: string; date: OwnDate }) {
    const [isTimed, setIsTimed] = useState(false);
    const { status, from, until } = date.answer;
    const canCome = status === 'yes' || status === 'partial';

    const save = (
        next: Answer['status'],
        from_time: string | null = null,
        until_time: string | null = null,
    ) =>
        router.put(
            answerRoute({ production, candidateDate: date.id }),
            { status: next, from_time, until_time },
            options,
        );

    /** Without a time left the answer is simply yes. */
    const saveTimes = (nextFrom: string | null, nextUntil: string | null) =>
        save(nextFrom || nextUntil ? 'partial' : 'yes', nextFrom, nextUntil);

    return (
        <li
            className={cn(
                'rounded-lg border bg-surface p-3',
                status === 'partial' &&
                    !date.is_away &&
                    'border-2 border-green-bright',
            )}
        >
            <div className="flex flex-wrap items-center justify-between gap-x-2 gap-y-2">
                <div>
                    <p className="font-bold">{dayLabel(date.date)}</p>
                    <p className="text-small text-muted">
                        {[
                            date.kind && t(`event_kind.${date.kind}`),
                            date.start_time,
                        ]
                            .filter(Boolean)
                            .join(' · ')}
                    </p>
                </div>
                {date.is_away ? (
                    <p className="rounded-sm bg-negative-bg px-2 py-0.5 font-semibold text-negative-fg">
                        {t('absence.title')}
                    </p>
                ) : (
                    <div
                        role="group"
                        aria-label={dayLabel(date.date)}
                        className="flex gap-1"
                    >
                        {(['yes', 'maybe', 'no'] as const).map((each) => {
                            const isChosen =
                                each === 'yes' ? canCome : status === each;

                            return (
                                <Button
                                    key={each}
                                    variant={
                                        isChosen ? chosen[each] : 'outline'
                                    }
                                    aria-pressed={isChosen}
                                    className="px-2.5"
                                    onClick={() => {
                                        if (!isChosen) {
                                            save(each);
                                        }
                                    }}
                                >
                                    {t(`answer.${each}`)}
                                </Button>
                            );
                        })}
                    </div>
                )}
            </div>
            {canCome && !date.is_away && (
                <>
                    {isTimed || status === 'partial' ? (
                        <div className="mt-3 grid grid-cols-2 gap-3 border-t-1 border-soft pt-3">
                            {(['from', 'until'] as const).map((side) => {
                                const id = `${side}-${date.id}`;
                                const value = side === 'from' ? from : until;

                                return (
                                    <Field
                                        key={side}
                                        name={id}
                                        label={t(`availability.${side}`)}
                                    >
                                        <Input
                                            key={value}
                                            id={id}
                                            type="time"
                                            min={date.start_time}
                                            max={date.end_time}
                                            defaultValue={value ?? ''}
                                            onBlur={({ target }) => {
                                                const next =
                                                    target.value || null;

                                                if (next !== value) {
                                                    saveTimes(
                                                        side === 'from'
                                                            ? next
                                                            : from,
                                                        side === 'until'
                                                            ? next
                                                            : until,
                                                    );
                                                }
                                            }}
                                        />
                                    </Field>
                                );
                            })}
                        </div>
                    ) : (
                        <button
                            type="button"
                            className="mt-1 min-h-11 text-small underline underline-offset-4"
                            onClick={() => setIsTimed(true)}
                        >
                            {t('availability.set_time')}
                        </button>
                    )}
                </>
            )}
        </li>
    );
}
