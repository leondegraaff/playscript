import type { ReactNode } from 'react';
import Pill from '@/components/pill';
import { t } from '@/lib/i18n';
import { dayLabel, longDayLabel } from '@/lib/planning';
import { axisOf, labelPlace, stack } from '@/lib/timeline';
import { cn } from '@/lib/utils';
import type { Milestone, TimelinePeriod } from '@/types';

const tones = {
    on_track: 'positive',
    behind: 'negative',
    not_started: 'quiet',
} as const;

const columns = 'grid grid-cols-[12rem_1fr_8.5rem] gap-4';
/** The height of a line with labels above the chart. */
const LINE = 1.25;

/** Months as columns, a bar for every period and a line for today. */
export default function TimelineChart({
    periods,
    milestones,
    today,
    actions,
    onMilestone,
}: {
    periods: TimelinePeriod[];
    milestones: Milestone[];
    today: string;
    /** The menu of a period, for whoever may change it. */
    actions?: (period: TimelinePeriod) => ReactNode;
    onMilestone?: (milestone: Milestone) => void;
}) {
    const axis = axisOf([
        ...periods.flatMap(({ start_date, end_date }) => [
            start_date,
            end_date,
        ]),
        ...milestones.map(({ date }) => date),
    ]);
    const moments = [...milestones].sort((a, b) =>
        a.date.localeCompare(b.date),
    );
    const texts = moments.map(
        ({ name, date }) => `${name} · ${dayLabel(date).toLowerCase()}`,
    );
    // About one percent of the width to a letter.
    const places = stack(
        moments.map(({ date }, index) => ({
            at: axis.at(date),
            width: (texts[index]?.length ?? 0) * 1.1,
        })),
    );
    const lines = Math.max(0, ...places.map(({ line }) => line + 1));
    const hasToday = axis.has(today);

    return (
        <div className="overflow-x-auto rounded-lg border bg-surface p-5">
            <div className="min-w-4xl">
                <div className={columns}>
                    <div />
                    <div
                        className="relative"
                        style={{
                            height: `${(lines + (hasToday ? 1 : 0)) * LINE + 0.5}rem`,
                        }}
                    >
                        {moments.map((milestone, index) => {
                            const { line, isAfter } = places[index] ?? {
                                line: 0,
                                isAfter: false,
                            };
                            const at = axis.at(milestone.date);
                            const Tag = onMilestone ? 'button' : 'span';

                            return (
                                <Tag
                                    key={milestone.id}
                                    {...(onMilestone && {
                                        type: 'button',
                                        onClick: () => onMilestone(milestone),
                                    })}
                                    className={cn(
                                        'absolute text-caption font-semibold whitespace-nowrap',
                                        onMilestone &&
                                            'underline-offset-4 hover:underline',
                                    )}
                                    style={{
                                        top: `${line * LINE}rem`,
                                        ...(isAfter
                                            ? { left: `calc(${at}% + 6px)` }
                                            : {
                                                  right: `calc(${100 - at}% + 6px)`,
                                              }),
                                    }}
                                >
                                    {texts[index]}
                                </Tag>
                            );
                        })}
                        {hasToday && (
                            <span
                                className="absolute -translate-x-1/2 rounded-sm bg-ink px-2 text-caption font-semibold text-surface"
                                style={{
                                    left: `${axis.at(today)}%`,
                                    top: `${lines * LINE}rem`,
                                }}
                            >
                                {t('timeline.today')}
                            </span>
                        )}
                    </div>
                    <div />
                </div>

                <div
                    className={cn(
                        columns,
                        'pb-1.5 text-caption font-semibold text-muted',
                    )}
                >
                    <div>{t('timeline.stream')}</div>
                    <div className="relative h-5" aria-hidden="true">
                        {axis.months.map(({ name, at }) => (
                            <span
                                key={at}
                                className="absolute pl-2"
                                style={{ left: `${at}%` }}
                            >
                                {name}
                            </span>
                        ))}
                    </div>
                    <div className="text-right">{t('timeline.status')}</div>
                </div>

                <div className="relative">
                    <div
                        aria-hidden="true"
                        className={cn(columns, 'absolute inset-0')}
                    >
                        <div />
                        <div className="relative">
                            {axis.months.slice(1).map(({ at }) => (
                                <span
                                    key={at}
                                    className="absolute inset-y-0 border-l-1 border-soft"
                                    style={{ left: `${at}%` }}
                                />
                            ))}
                        </div>
                    </div>
                    <ul className="relative">
                        {periods.map((period) => (
                            <Row
                                key={period.id}
                                period={period}
                                from={axis.at(period.start_date)}
                                until={axis.at(period.end_date)}
                                tickAt={axis.at}
                                actions={actions?.(period)}
                            />
                        ))}
                    </ul>
                    <div
                        aria-hidden="true"
                        className={cn(
                            columns,
                            'pointer-events-none absolute inset-0',
                        )}
                    >
                        <div />
                        <div className="relative">
                            {moments.map(({ id, date }) => (
                                <span
                                    key={id}
                                    className="absolute inset-y-0 border-l-2 border-dashed border-line"
                                    style={{ left: `${axis.at(date)}%` }}
                                />
                            ))}
                            {hasToday && (
                                <span
                                    className="absolute inset-y-0 border-l-2 border-ink"
                                    style={{ left: `${axis.at(today)}%` }}
                                />
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}

function Row({
    period,
    from,
    until,
    tickAt,
    actions,
}: {
    period: TimelinePeriod;
    from: number;
    until: number;
    tickAt: (date: string) => number;
    actions?: ReactNode;
}) {
    const { done, total, label, status, ticks } = period.progress;
    const place = labelPlace(from, until);

    return (
        <li className={cn(columns, 'items-center border-t-1 border-soft')}>
            <div className="flex items-center justify-between py-1">
                <div className="min-w-0">
                    <strong className="block font-semibold">
                        {period.name}
                    </strong>
                    <span className="block text-caption text-muted">
                        {period.subtitle}
                    </span>
                    <span className="sr-only">
                        {t('timeline.from_until', {
                            from: longDayLabel(period.start_date),
                            until: longDayLabel(period.end_date),
                        })}
                    </span>
                </div>
                {actions}
            </div>
            <div
                className={cn('relative', place === 'below' ? 'h-17' : 'h-13')}
            >
                <span
                    className="absolute top-3.5 h-4.5 min-w-1.5 overflow-hidden rounded-sm bg-tint ring-1 ring-soft ring-inset"
                    style={{ left: `${from}%`, width: `${until - from}%` }}
                >
                    {total !== null && total > 0 && (
                        <span
                            className="block h-full rounded-sm bg-green-bright"
                            style={{
                                width: `${Math.min((done ?? 0) / total, 1) * 100}%`,
                            }}
                        />
                    )}
                </span>
                {ticks.map((date) => (
                    <span
                        key={date}
                        aria-hidden="true"
                        className="absolute top-9.5 h-2 w-0.5 bg-line"
                        style={{ left: `${tickAt(date)}%` }}
                    />
                ))}
                {label && (
                    <span
                        className={cn(
                            'absolute text-caption whitespace-nowrap text-muted',
                            place === 'below' ? 'top-12' : 'top-3.5',
                            place !== 'below' && 'bg-surface px-0.5',
                        )}
                        style={
                            place === 'before'
                                ? { right: `calc(${100 - from}% + 6px)` }
                                : {
                                      left:
                                          place === 'after'
                                              ? `calc(${until}% + 6px)`
                                              : `${from}%`,
                                  }
                        }
                    >
                        {label}
                    </span>
                )}
            </div>
            <div className="text-right">
                {status && (
                    <Pill tone={tones[status]}>{t(`timeline.${status}`)}</Pill>
                )}
            </div>
        </li>
    );
}
