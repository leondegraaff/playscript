import { router } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
import ConfirmDialog from '@/components/confirm-dialog';
import Field from '@/components/field';
import FormDialog from '@/components/form-dialog';
import GroupPicker from '@/components/group-picker';
import Tick from '@/components/tick';
import { Button } from '@/components/ui/button';
import { Input, Select } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { addDays, dayLabel, eventKinds, longDayLabel } from '@/lib/planning';
import type { Round } from '@/pages/productions/planning/availability';
import * as roundRoutes from '@/routes/productions/planning/rounds';
import * as dateRoutes from '@/routes/productions/planning/rounds/dates';
import type { GroupOption } from '@/types';

const options = {
    preserveScroll: true,
    preserveState: true,
    onError: () => toast.error(t('common.something_went_wrong')),
};

/** Adds a round, or edits the given one. */
export function RoundDialog({
    production,
    round,
    groups,
    trigger,
}: {
    production: string;
    round?: Round;
    groups: GroupOption[];
    trigger: ReactNode;
}) {
    return (
        <FormDialog
            title={t(round ? 'round.edit' : 'round.new')}
            form={
                round
                    ? roundRoutes.update.form({
                          production,
                          availabilityRound: round.id,
                      })
                    : roundRoutes.store.form(production)
            }
            trigger={trigger}
            fields={(errors) => (
                <>
                    <Field
                        name="title"
                        label={t('round.title')}
                        error={errors.title}
                    >
                        <Input
                            id="title"
                            name="title"
                            defaultValue={round?.title}
                            maxLength={255}
                            required
                        />
                    </Field>
                    <Field
                        name="deadline"
                        label={t('round.deadline')}
                        error={errors.deadline}
                    >
                        <Input
                            id="deadline"
                            name="deadline"
                            type="date"
                            defaultValue={round?.deadline}
                            required
                        />
                    </Field>
                    <GroupPicker
                        label={t('round.groups')}
                        options={groups}
                        selected={round?.groups ?? ['everyone']}
                        error={errors.groups}
                    />
                    <Tick
                        name="is_for_casting"
                        value="1"
                        label={t('round.for_casting')}
                        defaultChecked={round?.is_for_casting}
                    />
                </>
            )}
        />
    );
}

function unusedLabel(count: number): string {
    if (count === 0) {
        return t('round.unused_none');
    }

    return count === 1
        ? t('round.unused_one')
        : t('round.unused_many', { count });
}

export default function RoundDates({
    production,
    round,
    groups,
}: {
    production: string;
    round: Round;
    groups: GroupOption[];
}) {
    const place = { production, availabilityRound: round.id };
    const close = (closed: boolean) =>
        router.put(roundRoutes.close(place), { closed }, options);

    return (
        <section className="grid gap-4 rounded-lg border bg-surface p-4 md:p-5">
            <div className="flex flex-wrap items-center gap-2">
                <div className="mr-auto">
                    <h2 className="text-lg font-bold">{round.title}</h2>
                    <p className="text-muted">
                        {round.is_closed
                            ? t('round.closed')
                            : t('availability.confirm_before', {
                                  date: longDayLabel(
                                      round.deadline,
                                  ).toLowerCase(),
                              })}
                    </p>
                </div>
                <RoundDialog
                    production={production}
                    round={round}
                    groups={groups}
                    trigger={
                        <Button variant="outline">{t('common.edit')}</Button>
                    }
                />
                {round.is_closed ? (
                    <Button variant="outline" onClick={() => close(false)}>
                        {t('round.open')}
                    </Button>
                ) : (
                    <ConfirmDialog
                        title={t('round.close_title')}
                        description={unusedLabel(
                            round.dates.filter(
                                ({ planned }) => planned.length === 0,
                            ).length,
                        )}
                        confirmLabel={t('round.close')}
                        onConfirm={() => close(true)}
                    >
                        <Button variant="outline">{t('round.close')}</Button>
                    </ConfirmDialog>
                )}
                <ConfirmDialog
                    title={t('round.remove_title', { name: round.title })}
                    description={t('round.remove_text')}
                    onConfirm={() =>
                        router.delete(roundRoutes.destroy(place), options)
                    }
                >
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label={t('round.remove_title', {
                            name: round.title,
                        })}
                    >
                        <Trash2 aria-hidden="true" />
                    </Button>
                </ConfirmDialog>
                <DatesDialog production={production} round={round} />
            </div>

            {round.dates.length === 0 ? (
                <p className="text-muted">{t('availability.empty')}</p>
            ) : (
                <ul className="divide-y-1 divide-soft">
                    {round.dates.map((date) => (
                        <li
                            key={date.id}
                            className="flex min-h-12 items-center gap-3"
                        >
                            <strong className="w-24">
                                {dayLabel(date.date)}
                            </strong>
                            <span className="flex-1 text-muted">
                                {[
                                    `${date.start_time} - ${date.end_time}`,
                                    date.kind && t(`event_kind.${date.kind}`),
                                ]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </span>
                            <ConfirmDialog
                                title={t('date.remove_title', {
                                    date: dayLabel(date.date),
                                })}
                                description={t('date.remove_text')}
                                onConfirm={() =>
                                    router.delete(
                                        dateRoutes.destroy({
                                            ...place,
                                            date: date.id,
                                        }),
                                        options,
                                    )
                                }
                            >
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    aria-label={t('date.remove_title', {
                                        date: dayLabel(date.date),
                                    })}
                                >
                                    <Trash2 aria-hidden="true" />
                                </Button>
                            </ConfirmDialog>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}

type Row = {
    key: number;
    date: string;
    start_time: string;
    end_time: string;
    kind: string;
};

/** Several dates at once; each next one starts a week after the last. */
function DatesDialog({
    production,
    round,
}: {
    production: string;
    round: Round;
}) {
    const last = round.dates.at(-1);
    const first: Row = {
        key: 0,
        date: last ? addDays(last.date, 7) : '',
        start_time: last?.start_time ?? '19:30',
        end_time: last?.end_time ?? '21:30',
        kind: last?.kind ?? 'rehearsal',
    };
    const [open, setOpen] = useState(false);
    const [rows, setRows] = useState<Row[]>([first]);

    const change = (key: number, value: Partial<Row>) =>
        setRows((rows) =>
            rows.map((row) => (row.key === key ? { ...row, ...value } : row)),
        );

    return (
        <FormDialog
            title={t('date.add')}
            submitLabel={t('common.add')}
            form={dateRoutes.store.form({
                production,
                availabilityRound: round.id,
            })}
            open={open}
            onOpenChange={(next) => {
                setOpen(next);

                if (next) {
                    setRows([first]);
                }
            }}
            trigger={<Button variant="outline">{t('date.add')}</Button>}
            fields={(errors) => (
                <>
                    {rows.map((row, index) => {
                        const name = (field: string) =>
                            `dates[${index}][${field}]`;
                        const error = (field: string) =>
                            errors[`dates.${index}.${field}`];

                        return (
                            <div
                                key={row.key}
                                className="grid grid-cols-2 gap-3 border-b-1 border-soft pb-4"
                            >
                                <Field
                                    name={name('date')}
                                    label={t('date.date')}
                                    error={error('date')}
                                >
                                    <Input
                                        id={name('date')}
                                        name={name('date')}
                                        type="date"
                                        value={row.date}
                                        onChange={({ target }) =>
                                            change(row.key, {
                                                date: target.value,
                                            })
                                        }
                                        required
                                    />
                                </Field>
                                <Field
                                    name={name('kind')}
                                    label={t('date.kind')}
                                    error={error('kind')}
                                >
                                    <Select
                                        id={name('kind')}
                                        name={name('kind')}
                                        value={row.kind}
                                        onChange={({ target }) =>
                                            change(row.key, {
                                                kind: target.value,
                                            })
                                        }
                                    >
                                        <option value="">
                                            {t('date.any_kind')}
                                        </option>
                                        {eventKinds.map((kind) => (
                                            <option key={kind} value={kind}>
                                                {t(`event_kind.${kind}`)}
                                            </option>
                                        ))}
                                    </Select>
                                </Field>
                                {(['start', 'end'] as const).map((side) => (
                                    <Field
                                        key={side}
                                        name={name(`${side}_time`)}
                                        label={t(`date.${side}`)}
                                        error={error(`${side}_time`)}
                                    >
                                        <Input
                                            id={name(`${side}_time`)}
                                            name={name(`${side}_time`)}
                                            type="time"
                                            value={row[`${side}_time`]}
                                            onChange={({ target }) =>
                                                change(row.key, {
                                                    [`${side}_time`]:
                                                        target.value,
                                                })
                                            }
                                            required
                                        />
                                    </Field>
                                ))}
                                {rows.length > 1 && (
                                    <Button
                                        variant="ghost"
                                        className="justify-self-start"
                                        onClick={() =>
                                            setRows(
                                                rows.filter(
                                                    ({ key }) =>
                                                        key !== row.key,
                                                ),
                                            )
                                        }
                                        type="button"
                                    >
                                        {t('common.remove')}
                                    </Button>
                                )}
                            </div>
                        );
                    })}
                    <Button
                        type="button"
                        variant="outline"
                        className="justify-self-start"
                        onClick={() => {
                            const previous = rows.at(-1) ?? first;
                            setRows([
                                ...rows,
                                {
                                    ...previous,
                                    key: previous.key + 1,
                                    date: previous.date
                                        ? addDays(previous.date, 7)
                                        : '',
                                },
                            ]);
                        }}
                    >
                        <Plus aria-hidden="true" />
                        {t('date.add_row')}
                    </Button>
                </>
            )}
        />
    );
}
