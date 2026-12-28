import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AnswerBadge from '@/components/answer-badge';
import DatePlanPanel, { CoverageSummary } from '@/components/date-plan';
import GroupFilter from '@/components/group-filter';
import PlanningPage from '@/components/planning-page';
import RoundDates, { RoundDialog } from '@/components/round-dates';
import { Button } from '@/components/ui/button';
import { Select } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { countLabel, dayLabel, partLabel } from '@/lib/planning';
import { cn } from '@/lib/utils';
import { availability, myAvailability } from '@/routes/productions/planning';
import type {
    Answer,
    CandidateDate,
    Coverage,
    DatePlan,
    GroupOption,
    PlanningMember,
} from '@/types';

export type Round = {
    id: number;
    title: string;
    deadline: string;
    is_closed: boolean;
    is_for_casting: boolean;
    groups: string[];
    dates: (CandidateDate & { planned: string[] })[];
};

type Member = PlanningMember & {
    has_confirmed: boolean;
    answers: Record<number, Answer>;
};

const datesLabel = (count: number) =>
    count === 1
        ? t('availability.date_one')
        : t('availability.dates_count', { count });

export default function Availability({
    rounds,
    round,
    members,
    groups,
    plan,
    coverage,
}: {
    rounds: { id: number; title: string }[];
    round: Round | null;
    members: Member[];
    groups: GroupOption[];
    plan: DatePlan | null;
    coverage: Coverage | null;
}) {
    const production = usePage().props.currentProduction;
    const [view, setView] = useState<'dates' | 'answers'>('answers');
    const [dateId, setDateId] = useState(plan?.id ?? null);

    if (!production) {
        return null;
    }

    const { slug, can } = production;
    const date = round?.dates.find(({ id }) => id === dateId);
    const current = can.plan && round?.dates.length === 0 ? 'dates' : view;

    return (
        <PlanningPage
            title={t('planning.availability')}
            actions={
                <>
                    <Button variant="outline" asChild>
                        <Link href={myAvailability(slug)}>
                            {t('availability.mine')}
                        </Link>
                    </Button>
                    {can.plan && (
                        <RoundDialog
                            production={slug}
                            groups={groups}
                            trigger={<Button>{t('round.new')}</Button>}
                        />
                    )}
                </>
            }
        >
            {rounds.length > 1 && round && (
                <Select
                    aria-label={t('round.choose')}
                    value={round.id}
                    className="max-w-sm"
                    onChange={({ target }) =>
                        router.get(
                            availability(slug, {
                                query: { round: target.value },
                            }),
                        )
                    }
                >
                    {rounds.map(({ id, title }) => (
                        <option key={id} value={id}>
                            {title}
                        </option>
                    ))}
                </Select>
            )}

            {!round && <p className="text-muted">{t('availability.empty')}</p>}

            {round && can.plan && (
                <div className="grid gap-3 sm:grid-cols-2">
                    {(
                        [
                            [
                                'dates',
                                t('availability.dates'),
                                datesLabel(round.dates.length),
                            ],
                            [
                                'answers',
                                t('planning.availability'),
                                t('availability.confirmed_count', {
                                    count: members.filter(
                                        ({ has_confirmed }) => has_confirmed,
                                    ).length,
                                    total: members.length,
                                }),
                            ],
                        ] as const
                    ).map(([key, title, text]) => (
                        <button
                            key={key}
                            type="button"
                            aria-pressed={current === key}
                            onClick={() => setView(key)}
                            className={cn(
                                'rounded-md border px-4 py-2 text-left',
                                current === key
                                    ? 'border-slate bg-slate text-on-slate'
                                    : 'bg-surface hover:bg-ground',
                            )}
                        >
                            <span className="block font-bold">{title}</span>
                            <span className="block">{text}</span>
                        </button>
                    ))}
                </div>
            )}

            {round && current === 'dates' && (
                <RoundDates
                    key={round.id}
                    production={slug}
                    round={round}
                    groups={groups}
                />
            )}
            {round && current === 'answers' && (
                <div
                    className={cn(
                        'grid min-w-0 items-start gap-4',
                        date && 'lg:grid-cols-[minmax(0,1fr)_20rem]',
                    )}
                >
                    <Answers
                        round={round}
                        members={members}
                        groups={groups}
                        dateId={dateId}
                        onDate={can.plan ? setDateId : undefined}
                    />
                    {date && (
                        <DatePlanPanel
                            key={date.id}
                            production={slug}
                            date={date}
                            plan={plan}
                            onClose={() => setDateId(null)}
                        />
                    )}
                </div>
            )}
            {coverage && round && current === 'answers' && (
                <CoverageSummary coverage={coverage} />
            )}
        </PlanningPage>
    );
}

function Answers({
    round,
    members,
    groups,
    dateId,
    onDate,
}: {
    round: Round;
    members: Member[];
    groups: GroupOption[];
    dateId: number | null;
    onDate?: (id: number) => void;
}) {
    const [group, setGroup] = useState('everyone');
    const present = groups.filter(({ key }) =>
        members.some((member) => member.groups.includes(key)),
    );
    const chosen = present.some(({ key }) => key === group)
        ? group
        : 'everyone';
    const shown = members.filter((member) => member.groups.includes(chosen));

    return (
        <section className="grid min-w-0 gap-4 rounded-lg border bg-surface p-4 md:p-5">
            <div className="flex flex-wrap items-center gap-2">
                <h2 className="mr-auto text-lg font-bold">{round.title}</h2>
                <GroupFilter
                    groups={present}
                    chosen={chosen}
                    onChoose={setGroup}
                />
            </div>

            {shown.length === 0 ? (
                <p className="text-muted">{t('availability.no_members')}</p>
            ) : (
                <div className="overflow-x-auto">
                    <table className="w-full border-separate border-spacing-0 text-left">
                        <thead>
                            <tr>
                                <th
                                    scope="col"
                                    className="sticky left-0 z-10 min-w-40 border-b-1 border-soft bg-surface py-2 pr-4 text-small text-muted"
                                >
                                    {t('availability.member')}
                                </th>
                                {round.dates.map((date) => (
                                    <th
                                        key={date.id}
                                        scope="col"
                                        className="border-b-1 border-soft px-3 py-2 whitespace-nowrap"
                                    >
                                        {onDate ? (
                                            <button
                                                type="button"
                                                aria-pressed={
                                                    date.id === dateId
                                                }
                                                className={cn(
                                                    '-mx-2 min-h-11 rounded-sm px-2 text-left',
                                                    date.id === dateId
                                                        ? 'bg-slate text-on-slate'
                                                        : 'underline underline-offset-4 hover:bg-soft',
                                                )}
                                                onClick={() => onDate(date.id)}
                                            >
                                                {dayLabel(date.date)}
                                                <span className="block text-small font-normal">
                                                    {date.start_time}
                                                </span>
                                            </button>
                                        ) : (
                                            <>
                                                {dayLabel(date.date)}
                                                <span className="block text-small font-normal text-muted">
                                                    {date.start_time}
                                                </span>
                                            </>
                                        )}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {shown.map((member) => (
                                <tr key={member.id}>
                                    <th
                                        scope="row"
                                        className="sticky left-0 z-10 border-b-1 border-soft bg-surface py-2 pr-4 font-semibold"
                                    >
                                        {member.name}
                                        <span className="block text-small font-normal text-muted">
                                            {partLabel(member)}
                                        </span>
                                    </th>
                                    {round.dates.map(({ id }) => (
                                        <td
                                            key={id}
                                            className="border-b-1 border-soft px-3 py-2"
                                        >
                                            {member.answers[id] && (
                                                <AnswerBadge
                                                    answer={member.answers[id]}
                                                />
                                            )}
                                        </td>
                                    ))}
                                </tr>
                            ))}
                        </tbody>
                        <tfoot>
                            <tr>
                                <th
                                    scope="row"
                                    className="sticky left-0 z-10 bg-ground px-2 py-3"
                                >
                                    {t('availability.available')}
                                </th>
                                {round.dates.map(({ id }) => (
                                    <td
                                        key={id}
                                        className="bg-ground px-3 py-3 font-semibold"
                                    >
                                        {countLabel(
                                            shown.flatMap(
                                                ({ answers }) =>
                                                    answers[id] ?? [],
                                            ),
                                        )}
                                    </td>
                                ))}
                            </tr>
                            <tr>
                                <th
                                    scope="row"
                                    className="sticky left-0 z-10 bg-ground px-2 py-3"
                                >
                                    {t('availability.planned')}
                                </th>
                                {round.dates.map(({ id, planned }) => (
                                    <td
                                        key={id}
                                        className="bg-ground px-3 py-3"
                                    >
                                        {planned.length > 0 ? (
                                            planned.join(', ')
                                        ) : (
                                            <span className="text-muted">
                                                {t('availability.not_planned')}
                                            </span>
                                        )}
                                    </td>
                                ))}
                            </tr>
                        </tfoot>
                    </table>
                </div>
            )}
        </section>
    );
}
