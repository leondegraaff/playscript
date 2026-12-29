import { router, usePage } from '@inertiajs/react';
import { GripHorizontal } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import CheckMark from '@/components/check-mark';
import ConfirmDialog from '@/components/confirm-dialog';
import DepartmentsPage from '@/components/departments-page';
import Pill from '@/components/pill';
import SavedInput from '@/components/saved-input';
import ShowDaySelect from '@/components/show-day-select';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { dropPlace, tightLabel } from '@/lib/makeup';
import { dayLabel } from '@/lib/planning';
import { cn } from '@/lib/utils';
import * as makeupRoutes from '@/routes/productions/makeup';
import * as slotRoutes from '@/routes/productions/makeup/slots';
import { show as print } from '@/routes/productions/print';
import type { MakeupRow, ShowDay } from '@/types';

type Settings = {
    start_time: string;
    chairs: number;
    min_margin_minutes: number;
};

type Plan = {
    event_id: number;
    date: string;
    curtain: string;
    own_member_id: number;
    rows: MakeupRow[];
};

/** What the players do not see. */
type FullPlan = Plan &
    Settings & {
        is_released: boolean;
        is_adjusted: boolean;
        last_done: string | null;
        artists: string[];
    };

type Change = {
    chair?: number;
    position?: number;
    duration_minutes?: number;
    is_done?: boolean;
};

type OnChange = (row: MakeupRow, change: Change) => void;

const visit = {
    preserveScroll: true,
    preserveState: true,
    onError: (errors: Record<string, string>) => {
        toast.error(
            Object.values(errors)[0] ?? t('common.something_went_wrong'),
        );
    },
};

const isFull = (plan: Plan | FullPlan): plan is FullPlan => 'chairs' in plan;

/** Null when it is not a number; the server knows the limits. */
const whole = (text: string) => (/^\d{1,3}$/.test(text) ? Number(text) : null);

export default function Makeup({
    days,
    plan,
}: {
    days: ShowDay[];
    plan: Plan | FullPlan | null;
}) {
    const production = usePage().props.currentProduction;

    if (!production) {
        return null;
    }

    const { slug, can } = production;

    if (plan === null) {
        return (
            <DepartmentsPage title={t('makeup.title')}>
                <p className="text-muted">
                    {t(can.see_looks ? 'checks.no_days' : 'makeup.none')}
                </p>
            </DepartmentsPage>
        );
    }

    const full = isFull(plan) ? plan : null;
    const canEdit = full !== null && can.manage.includes('wardrobe');
    const place = { production: slug, event: plan.event_id };
    const change: OnChange = (row, data) =>
        router.patch(
            slotRoutes.update({ ...place, member: row.member_id }),
            data,
            visit,
        );

    return (
        <DepartmentsPage
            title={t('makeup.title')}
            subtitle={
                full
                    ? [
                          t(
                              full.is_released
                                  ? 'makeup.released'
                                  : full.is_adjusted
                                    ? 'makeup.adjusted'
                                    : 'makeup.proposal',
                          ),
                      ]
                    : [
                          dayLabel(plan.date),
                          t('makeup.curtain_at', { time: plan.curtain }),
                      ]
            }
        >
            <div className="flex flex-wrap items-center justify-between gap-3">
                <ShowDaySelect
                    days={days}
                    value={plan.event_id}
                    onChange={(event) =>
                        router.get(
                            makeupRoutes.index.url(slug, { query: { event } }),
                            {},
                            { ...visit, replace: true },
                        )
                    }
                />
                <div className="flex flex-wrap gap-2">
                    {canEdit && full.is_adjusted && (
                        <ConfirmDialog
                            title={t('makeup.new_proposal')}
                            description={t('makeup.new_proposal_warning')}
                            confirmLabel={t('makeup.new_proposal')}
                            onConfirm={() =>
                                router.post(
                                    makeupRoutes.propose(place),
                                    {},
                                    visit,
                                )
                            }
                        >
                            <Button variant="outline">
                                {t('makeup.new_proposal')}
                            </Button>
                        </ConfirmDialog>
                    )}
                    <Button variant="outline" asChild>
                        <a
                            href={print.url(
                                { production: slug, document: 'makeup' },
                                { query: { event: plan.event_id } },
                            )}
                        >
                            {t('makeup.print')}
                        </a>
                    </Button>
                    {canEdit && !full.is_released && plan.rows.length > 0 && (
                        <Button
                            onClick={() =>
                                router.post(
                                    makeupRoutes.release(place),
                                    {},
                                    visit,
                                )
                            }
                        >
                            {t('makeup.release')}
                        </Button>
                    )}
                </div>
            </div>
            <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_17rem]">
                {plan.rows.length === 0 ? (
                    <p className="text-muted">{t('makeup.empty')}</p>
                ) : (
                    <>
                        {full && (
                            <Table
                                plan={full}
                                onChange={canEdit ? change : undefined}
                            />
                        )}
                        <Cards
                            plan={plan}
                            chairs={full?.chairs ?? 0}
                            onChange={canEdit ? change : undefined}
                            className={full ? 'md:hidden' : 'max-w-2xl'}
                        />
                    </>
                )}
                {full && (
                    <SettingsPanel
                        plan={full}
                        onSave={
                            canEdit
                                ? (data) =>
                                      router.patch(
                                          makeupRoutes.update(place),
                                          data,
                                          visit,
                                      )
                                : undefined
                        }
                    />
                )}
            </div>
        </DepartmentsPage>
    );
}

/** By dragging, or from the menu of the row. */
function Table({ plan, onChange }: { plan: FullPlan; onChange?: OnChange }) {
    const [dragged, setDragged] = useState<MakeupRow | null>(null);
    const [target, setTarget] = useState<{
        id: number;
        isAfter: boolean;
    } | null>(null);
    const stop = () => {
        setDragged(null);
        setTarget(null);
    };

    return (
        <div className="overflow-x-auto rounded-lg border bg-surface max-md:hidden">
            <table className="w-full text-left">
                <thead>
                    <tr className="border-b-1 border-soft text-caption text-muted">
                        {onChange && (
                            <th scope="col">
                                <span className="sr-only">
                                    {t('makeup.done')}
                                </span>
                            </th>
                        )}
                        {(
                            [
                                'time',
                                'player',
                                'duration',
                                'chair',
                                'entrance',
                                'margin',
                            ] as const
                        ).map((column) => (
                            <th
                                key={column}
                                scope="col"
                                className="px-3 py-3 whitespace-nowrap"
                            >
                                {t(`makeup.${column}`)}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y-1 divide-soft">
                    {plan.rows.map((row) => (
                        <tr
                            key={row.member_id}
                            onDragOver={(event) => {
                                if (dragged) {
                                    event.preventDefault();
                                    const { top, height } =
                                        event.currentTarget.getBoundingClientRect();
                                    setTarget({
                                        id: row.member_id,
                                        isAfter:
                                            event.clientY > top + height / 2,
                                    });
                                }
                            }}
                            onDrop={(event) => {
                                event.preventDefault();
                                const place =
                                    dragged &&
                                    dropPlace(
                                        dragged,
                                        row,
                                        target?.isAfter ?? false,
                                    );

                                if (dragged && place) {
                                    onChange?.(dragged, place);
                                }

                                stop();
                            }}
                            className={cn(
                                dragged?.member_id === row.member_id &&
                                    'opacity-50',
                                row.is_done && 'text-muted',
                                target?.id === row.member_id &&
                                    dragged?.member_id !== row.member_id &&
                                    (target.isAfter
                                        ? 'shadow-[inset_0_-3px_0_var(--color-green-bright)]'
                                        : 'shadow-[inset_0_3px_0_var(--color-green-bright)]'),
                            )}
                        >
                            {onChange && (
                                <td className="py-1 pl-1">
                                    <div className="flex items-center">
                                        <RowMenu
                                            row={row}
                                            plan={plan}
                                            chairs={plan.chairs}
                                            onChange={onChange}
                                            onDragStart={() => setDragged(row)}
                                            onDragEnd={stop}
                                        />
                                        <DoneButton
                                            row={row}
                                            onChange={onChange}
                                        />
                                    </div>
                                </td>
                            )}
                            <td className="px-3 py-2 font-semibold">
                                {row.start}
                            </td>
                            <th scope="row" className="px-3 py-2 font-normal">
                                <strong>{row.player}</strong>
                                <span className="text-muted">
                                    {' · '}
                                    {row.role}
                                </span>
                            </th>
                            <td className="px-3 py-2 whitespace-nowrap">
                                {onChange ? (
                                    <span className="flex w-28 items-center gap-2">
                                        <Minutes
                                            label={t('makeup.duration_of', {
                                                name: row.player,
                                            })}
                                            value={row.duration_minutes}
                                            onSave={(duration_minutes) =>
                                                onChange(row, {
                                                    duration_minutes,
                                                })
                                            }
                                        />
                                        min
                                    </span>
                                ) : (
                                    t('makeup.minutes', {
                                        count: row.duration_minutes,
                                    })
                                )}
                            </td>
                            <td className="px-3 py-2 whitespace-nowrap">
                                {t('makeup.chair_number', {
                                    number: row.chair,
                                })}
                            </td>
                            <td className="px-3 py-2 whitespace-nowrap text-muted">
                                {row.entrance}
                            </td>
                            <td className="px-3 py-2">
                                <Margin row={row} />
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

/** On a phone, and for the players: when, who and where. */
function Cards({
    plan,
    chairs,
    onChange,
    className,
}: {
    plan: Plan;
    chairs: number;
    onChange?: OnChange;
    className: string;
}) {
    return (
        <ol className={cn('flex flex-col gap-2', className)}>
            {plan.rows.map((row) => {
                const isOwn = row.member_id === plan.own_member_id;

                return (
                    <li
                        key={row.member_id}
                        className={cn(
                            'flex min-h-14 items-center gap-2 rounded-lg border py-2 pr-2 pl-3 sm:gap-3 sm:pl-4',
                            isOwn
                                ? 'border-slate bg-slate text-on-slate'
                                : 'bg-surface',
                            row.is_done && !isOwn && 'border-soft text-muted',
                        )}
                    >
                        <strong className="w-12 shrink-0">{row.start}</strong>
                        <span className="min-w-0 flex-1 break-words">
                            <strong className="block">
                                {isOwn ? t('makeup.you') : row.player}
                            </strong>
                            <span
                                className={cn(
                                    'text-small',
                                    !isOwn && 'text-muted',
                                )}
                            >
                                {row.role}
                                {isOwn &&
                                    ` · ${t('makeup.long_minutes', { count: row.duration_minutes })}`}
                            </span>
                        </span>
                        <span className="flex shrink-0 flex-col items-end gap-1 pr-1 text-small">
                            {row.is_tight && <Margin row={row} />}
                            {t('makeup.chair_number', { number: row.chair })}
                        </span>
                        {onChange ? (
                            <span className="flex shrink-0">
                                <DoneButton row={row} onChange={onChange} />
                                <RowMenu
                                    row={row}
                                    plan={plan}
                                    chairs={chairs}
                                    onChange={onChange}
                                />
                            </span>
                        ) : (
                            row.is_done && (
                                <Pill tone="positive">{t('makeup.done')}</Pill>
                            )
                        )}
                    </li>
                );
            })}
        </ol>
    );
}

function DoneButton({ row, onChange }: { row: MakeupRow; onChange: OnChange }) {
    return (
        <button
            type="button"
            role="checkbox"
            aria-checked={row.is_done}
            aria-label={t('makeup.done_of', { name: row.player })}
            onClick={() => onChange(row, { is_done: !row.is_done })}
            className="flex size-11 items-center justify-center rounded-sm -outline-offset-2"
        >
            <CheckMark isChecked={row.is_done} />
        </button>
    );
}

function RowMenu({
    row,
    plan,
    chairs,
    onChange,
    onDragStart,
    onDragEnd,
}: {
    row: MakeupRow;
    plan: Plan;
    chairs: number;
    onChange: OnChange;
    onDragStart?: () => void;
    onDragEnd?: () => void;
}) {
    const [isOpen, setIsOpen] = useState(false);
    const { chair, position } = row;
    const last = plan.rows.filter((each) => each.chair === chair).length - 1;

    return (
        <span
            draggable={onDragStart !== undefined}
            onDragStart={(event) => {
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', row.player);
                onDragStart?.();
            }}
            onDragEnd={onDragEnd}
            // The menu would open as soon as the button goes down, and then
            // nothing can be dragged. Now it opens on a click.
            onPointerDownCapture={(event) => event.stopPropagation()}
            className="flex"
        >
            <DropdownMenu open={isOpen} onOpenChange={setIsOpen}>
                <DropdownMenuTrigger
                    aria-label={t('makeup.move', { name: row.player })}
                    onClick={() => setIsOpen(true)}
                    className="flex size-11 shrink-0 cursor-grab items-center justify-center rounded-sm -outline-offset-2"
                >
                    <GripHorizontal className="size-5" aria-hidden="true" />
                </DropdownMenuTrigger>
                <DropdownMenuContent align="start">
                    <DropdownMenuItem
                        disabled={position === 0}
                        onSelect={() =>
                            onChange(row, { chair, position: position - 1 })
                        }
                    >
                        {t('makeup.earlier')}
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        disabled={position === last}
                        onSelect={() =>
                            onChange(row, { chair, position: position + 1 })
                        }
                    >
                        {t('makeup.later')}
                    </DropdownMenuItem>
                    {Array.from({ length: chairs }, (_, index) => index + 1)
                        .filter((number) => number !== chair)
                        .map((number) => (
                            <DropdownMenuItem
                                key={number}
                                onSelect={() =>
                                    onChange(row, { chair: number, position })
                                }
                            >
                                {t('makeup.to_chair', { number })}
                            </DropdownMenuItem>
                        ))}
                </DropdownMenuContent>
            </DropdownMenu>
        </span>
    );
}

function Margin({ row }: { row: MakeupRow }) {
    const { margin = 0 } = row;

    return (
        <Pill
            tone={
                row.is_tight
                    ? 'negative'
                    : row.is_roomy
                      ? 'positive'
                      : 'outline'
            }
        >
            {row.is_roomy
                ? t('makeup.roomy')
                : t(margin < 0 ? 'makeup.after' : 'makeup.minutes', {
                      count: Math.abs(margin),
                  })}
        </Pill>
    );
}

function Minutes({
    label,
    value,
    onSave,
}: {
    label: string;
    value: number;
    onSave: (value: number) => void;
}) {
    return (
        <SavedInput
            aria-label={label}
            inputMode="numeric"
            value={String(value)}
            onSave={(text) => {
                const number = whole(text);

                if (number === null) {
                    toast.error(t('makeup.wrong_number'));
                } else {
                    onSave(number);
                }
            }}
        />
    );
}

function SettingsPanel({
    plan,
    onSave,
}: {
    plan: FullPlan;
    onSave?: (data: Partial<Settings>) => void;
}) {
    const tight = plan.rows.filter(({ is_tight }) => is_tight);
    const facts = [
        {
            label: t('makeup.from'),
            value: onSave ? (
                <Input
                    key={plan.start_time}
                    type="time"
                    aria-label={t('makeup.from')}
                    defaultValue={plan.start_time}
                    onBlur={({ target }) => {
                        if (target.value && target.value !== plan.start_time) {
                            onSave({ start_time: target.value });
                        }
                    }}
                />
            ) : (
                plan.start_time
            ),
        },
        { label: t('makeup.curtain'), value: plan.curtain },
        {
            label: t('makeup.chairs'),
            value: onSave ? (
                <Minutes
                    label={t('makeup.chairs')}
                    value={plan.chairs}
                    onSave={(chairs) => onSave({ chairs })}
                />
            ) : (
                plan.chairs
            ),
        },
        { label: t('makeup.artists'), value: plan.artists.join(', ') },
        { label: t('makeup.last_done'), value: plan.last_done },
        {
            label: t('makeup.min_margin'),
            value: onSave ? (
                <span className="flex items-center gap-2">
                    <Minutes
                        label={t('makeup.min_margin_minutes')}
                        value={plan.min_margin_minutes}
                        onSave={(min_margin_minutes) =>
                            onSave({ min_margin_minutes })
                        }
                    />
                    min
                </span>
            ) : (
                t('makeup.minutes', { count: plan.min_margin_minutes })
            ),
        },
    ].filter(({ value }) => value !== null && value !== '');

    return (
        <section
            aria-labelledby="makeup-day"
            className="flex flex-col gap-3 rounded-lg border bg-surface p-4"
        >
            <h2 id="makeup-day" className="text-lg font-bold">
                {dayLabel(plan.date)}
            </h2>
            <dl className="divide-y-1 divide-soft border-t-1 border-soft">
                {facts.map(({ label, value }) => (
                    <div
                        key={label}
                        className="flex min-h-13 items-center justify-between gap-4 py-1"
                    >
                        <dt className="shrink-0 text-muted">{label}</dt>
                        <dd
                            className={cn(
                                'min-w-0 font-semibold',
                                typeof value === 'object'
                                    ? 'w-28'
                                    : 'text-right',
                            )}
                        >
                            {value}
                        </dd>
                    </div>
                ))}
            </dl>
            {tight.length > 0 && (
                <ul
                    role="status"
                    className="flex flex-col gap-1 rounded-md bg-negative-bg px-3 py-2 font-semibold text-negative-fg"
                >
                    {tight.map((row) => (
                        <li key={row.member_id}>{tightLabel(row)}</li>
                    ))}
                </ul>
            )}
        </section>
    );
}
