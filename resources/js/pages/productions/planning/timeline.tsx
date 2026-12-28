import { router, usePage } from '@inertiajs/react';
import { MoreHorizontal } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import ConfirmDialog from '@/components/confirm-dialog';
import PlanningPage from '@/components/planning-page';
import TimelineChart from '@/components/timeline-chart';
import { MilestoneDialog, PeriodDialog } from '@/components/timeline-dialogs';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { t } from '@/lib/i18n';
import { longDayLabel } from '@/lib/planning';
import { destroy as destroyMilestone } from '@/routes/productions/planning/milestones';
import { destroy, move } from '@/routes/productions/planning/periods';
import type { Milestone, TimelinePeriod } from '@/types';

/** What is open: a new one, one to change, or one to remove. */
type Open =
    | { kind: 'period'; period?: TimelinePeriod }
    | { kind: 'milestone'; milestone?: Milestone }
    | { kind: 'remove'; name: string; url: string };

const options = {
    preserveScroll: true,
    onError: () => toast.error(t('common.something_went_wrong')),
};

export default function Timeline({
    today,
    periods,
    milestones,
}: {
    today: string;
    periods: TimelinePeriod[];
    milestones: Milestone[];
}) {
    const production = usePage().props.currentProduction;
    const [open, setOpen] = useState<Open | null>(null);

    if (!production) {
        return null;
    }

    const { slug, can } = production;
    const close = () => setOpen(null);
    const dates = [
        ...periods.flatMap(({ start_date, end_date }) => [
            start_date,
            end_date,
        ]),
        ...milestones.map(({ date }) => date),
    ].sort();
    const [first] = dates;
    const last = dates[dates.length - 1];

    return (
        <PlanningPage
            title={t('planning.timeline')}
            subtitle={
                first && last
                    ? t('timeline.from_until', {
                          from: longDayLabel(first).toLowerCase(),
                          until: longDayLabel(last).toLowerCase(),
                      })
                    : undefined
            }
            actions={
                can.plan && (
                    <>
                        <Button
                            variant="outline"
                            onClick={() => setOpen({ kind: 'period' })}
                        >
                            {t('timeline.add_period')}
                        </Button>
                        <Button
                            variant="outline"
                            onClick={() => setOpen({ kind: 'milestone' })}
                        >
                            {t('timeline.add_milestone')}
                        </Button>
                    </>
                )
            }
        >
            {dates.length === 0 ? (
                <p className="text-muted">{t('timeline.empty')}</p>
            ) : (
                <TimelineChart
                    periods={periods}
                    milestones={milestones}
                    today={today}
                    onMilestone={
                        can.plan
                            ? (milestone) =>
                                  setOpen({ kind: 'milestone', milestone })
                            : undefined
                    }
                    actions={
                        can.plan
                            ? (period) => (
                                  <PeriodMenu
                                      production={slug}
                                      period={period}
                                      isFirst={period === periods[0]}
                                      isLast={
                                          period === periods[periods.length - 1]
                                      }
                                      onOpen={setOpen}
                                  />
                              )
                            : undefined
                    }
                />
            )}

            {open?.kind === 'period' && (
                <PeriodDialog
                    production={slug}
                    period={open.period}
                    open
                    onOpenChange={close}
                />
            )}
            {open?.kind === 'milestone' && (
                <MilestoneDialog
                    production={slug}
                    milestone={open.milestone}
                    open
                    onOpenChange={close}
                    onRemove={({ id, name }) =>
                        setOpen({
                            kind: 'remove',
                            name,
                            url: destroyMilestone.url({
                                production: slug,
                                milestone: id,
                            }),
                        })
                    }
                />
            )}
            {open?.kind === 'remove' && (
                <ConfirmDialog
                    title={t('common.remove_name', { name: open.name })}
                    description={t('common.irreversible')}
                    open
                    onOpenChange={close}
                    onConfirm={() => router.delete(open.url, options)}
                />
            )}
        </PlanningPage>
    );
}

function PeriodMenu({
    production,
    period,
    isFirst,
    isLast,
    onOpen,
}: {
    production: string;
    period: TimelinePeriod;
    isFirst: boolean;
    isLast: boolean;
    onOpen: (open: Open) => void;
}) {
    const place = { production, timelinePeriod: period.id };
    const go = (by: number) => router.put(move.url(place), { by }, options);

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label={t('common.actions_for', { name: period.name })}
                >
                    <MoreHorizontal aria-hidden="true" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                <DropdownMenuItem
                    onSelect={() => onOpen({ kind: 'period', period })}
                >
                    {t('common.edit')}
                </DropdownMenuItem>
                {!isFirst && (
                    <DropdownMenuItem onSelect={() => go(-1)}>
                        {t('common.move_up')}
                    </DropdownMenuItem>
                )}
                {!isLast && (
                    <DropdownMenuItem onSelect={() => go(1)}>
                        {t('common.move_down')}
                    </DropdownMenuItem>
                )}
                <DropdownMenuItem
                    onSelect={() =>
                        onOpen({
                            kind: 'remove',
                            name: period.name,
                            url: destroy.url(place),
                        })
                    }
                >
                    {t('common.remove')}
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
