import { Link } from '@inertiajs/react';
import DepartmentsPage from '@/components/departments-page';
import Pill from '@/components/pill';
import ProgressBar from '@/components/progress-bar';
import WorkStatus from '@/components/work-status';
import { duration } from '@/lib/duration';
import { t } from '@/lib/i18n';
import { dayLabel } from '@/lib/planning';
import { euro, kindOf } from '@/lib/work';
import type { Department, WorkCard } from '@/types';

type DepartmentCard = {
    department: Department;
    done: number;
    total: number;
    /** The names of who leads it. */
    heads: string;
    /** Null when it is not for this member to know. */
    cost_cents: number | null;
    /** What has to be done first. */
    next: WorkCard[];
};

type Attention = { url: string } & (
    | { kind: 'tight'; text: string; seconds: number }
    | { kind: 'orphaned'; text: string; revision: number | null }
    | { kind: 'unowned' | 'late'; count: number }
);

export default function Overview({
    cards,
    attention,
}: {
    cards: DepartmentCard[];
    attention: Attention[];
}) {
    const sum = (of: (card: DepartmentCard) => number) =>
        cards.reduce((total, card) => total + of(card), 0);
    const total = sum((card) => card.total);

    return (
        <DepartmentsPage
            title={t('departments.title')}
            subtitle={[
                total > 0 &&
                    t('overview.done', {
                        done: sum(({ done }) => done),
                        total,
                    }),
                cards.some(({ cost_cents }) => cost_cents !== null) &&
                    t('overview.spent', {
                        amount: euro(sum(({ cost_cents }) => cost_cents ?? 0)),
                    }),
            ]}
        >
            <div className="flex flex-col gap-4 xl:flex-row xl:items-start">
                <div className="grid min-w-0 flex-1 gap-4 lg:grid-cols-2">
                    {cards.map((card) => (
                        <Card key={card.department} card={card} />
                    ))}
                </div>
                {attention.length > 0 && (
                    <section
                        aria-labelledby="attention"
                        className="rounded-lg border bg-surface p-5 xl:w-72 xl:shrink-0"
                    >
                        <h2 id="attention" className="text-lg font-semibold">
                            {t('overview.attention')}
                        </h2>
                        <ul className="mt-2 divide-y-1 divide-soft border-t-1 border-soft">
                            {attention.map((row, index) => (
                                <li key={index}>
                                    <Link
                                        href={row.url}
                                        className="block py-2.5 hover:underline"
                                    >
                                        <Pill
                                            tone={
                                                row.kind === 'tight' ||
                                                row.kind === 'late'
                                                    ? 'negative'
                                                    : 'quiet'
                                            }
                                        >
                                            {row.kind === 'orphaned' &&
                                            row.revision
                                                ? t('overview.orphaned_in', {
                                                      number: row.revision,
                                                  })
                                                : t(`overview.${row.kind}`)}
                                        </Pill>
                                        <span className="mt-1 block break-words">
                                            {textOf(row)}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
            </div>
        </DepartmentsPage>
    );
}

function textOf(row: Attention): string {
    if (row.kind === 'tight') {
        return `${row.text} · ${duration(row.seconds)}`;
    }

    if (row.kind === 'orphaned') {
        return row.text;
    }

    return row.count === 1
        ? t('tasks.count_one')
        : t('tasks.count_many', { count: row.count });
}

function Card({ card }: { card: DepartmentCard }) {
    const { department, done, total, heads, cost_cents: cost, next } = card;

    return (
        <section
            aria-labelledby={department}
            className="min-w-0 rounded-lg border bg-surface p-5"
        >
            <header className="flex items-baseline justify-between gap-3">
                <h2 id={department} className="text-lg font-semibold">
                    {t(`department.${department}`)}
                </h2>
                <p className="text-right text-small text-muted">{heads}</p>
            </header>
            <p className="mt-2 flex items-center gap-3">
                <ProgressBar value={done} total={total} />
                <span>{t('overview.of', { done, total })}</span>
                {cost !== null && (
                    <strong className="ml-auto">{euro(cost)}</strong>
                )}
            </p>
            {next.length > 0 && (
                <ul className="mt-3 divide-y-1 divide-soft border-t-1 border-soft">
                    {next.map((work) => (
                        <li
                            key={`${work.type}:${work.id}`}
                            className="flex items-center gap-3"
                        >
                            <Link
                                href={work.url}
                                className="flex min-h-11 min-w-0 flex-1 flex-col justify-center py-1.5 hover:underline"
                            >
                                <span className="break-words">
                                    {work.title}
                                </span>
                                <span className="text-small text-muted">
                                    {[
                                        work.owner ?? t('work.nobody'),
                                        work.due_date &&
                                            dayLabel(work.due_date),
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </span>
                            </Link>
                            <WorkStatus kind={kindOf(work.type)} work={work} />
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
