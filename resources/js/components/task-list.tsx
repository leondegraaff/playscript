import { Link, router } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import CheckMark from '@/components/check-mark';
import Pill from '@/components/pill';
import { Button } from '@/components/ui/button';
import { Select } from '@/components/ui/input';
import WorkDue from '@/components/work-due';
import WorkStatus from '@/components/work-status';
import { t } from '@/lib/i18n';
import { today } from '@/lib/planning';
import type { PeriodBlock } from '@/lib/tasks';
import { byPeriod, placeLabel, premiereLabel, spanLabel } from '@/lib/tasks';
import { cn } from '@/lib/utils';
import { kindOf } from '@/lib/work';
import { assign } from '@/routes/productions/tasks';
import type { TaskPeriod, WorkCard, WorkGroup } from '@/types';

const keyOf = ({ type, id }: WorkCard) => `${type}:${id}`;

/** All work under each other, per period. */
export default function TaskList({
    production,
    cards,
    periods,
    premiere,
    canArrange,
    onOpen,
    onMove,
}: {
    production: string;
    cards: WorkCard[];
    periods: TaskPeriod[];
    premiere: string | null;
    /** Divide the tasks over the periods. */
    canArrange: boolean;
    onOpen: (id: number) => void;
    onMove: (card: WorkCard, group: WorkGroup) => void;
}) {
    const [picked, setPicked] = useState<number[] | null>(null);
    const [target, setTarget] = useState('');
    const [dragged, setDragged] = useState<number | null>(null);
    const tasks = cards.filter(({ type }) => type === 'task');
    // Of what is still there: a filter or someone else may have taken it away.
    const chosen = tasks.filter(({ id }) => picked?.includes(id));
    const put = (ids: number[], period: number | null) =>
        router.put(
            assign(production),
            { tasks: ids, task_period_id: period },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => setPicked((now) => (now === null ? now : [])),
            },
        );
    const blocks = byPeriod(cards, periods, today()).filter(
        // An empty one is only a place to put something.
        (block) => canArrange || block.cards.length > 0,
    );

    return (
        <>
            {canArrange && periods.length > 0 && tasks.length > 0 && (
                <div className="flex flex-wrap items-center gap-3">
                    <Button
                        variant={picked ? 'chosen' : 'outline'}
                        aria-pressed={picked !== null}
                        onClick={() => setPicked(picked ? null : [])}
                    >
                        {t(picked ? 'tasks.stop_picking' : 'tasks.pick')}
                    </Button>
                    {picked && (
                        <>
                            <span role="status">
                                {chosen.length === 1
                                    ? t('tasks.picked_one')
                                    : t('tasks.picked_many', {
                                          count: chosen.length,
                                      })}
                            </span>
                            <Select
                                aria-label={t('tasks.period')}
                                value={target}
                                onChange={({ target }) =>
                                    setTarget(target.value)
                                }
                                className="w-auto"
                            >
                                <option value="">{t('tasks.no_period')}</option>
                                {periods.map(({ id, name }) => (
                                    <option key={id} value={id}>
                                        {name}
                                    </option>
                                ))}
                            </Select>
                            <Button
                                variant="outline"
                                disabled={chosen.length === 0}
                                onClick={() =>
                                    put(
                                        chosen.map(({ id }) => id),
                                        Number(target) || null,
                                    )
                                }
                            >
                                {t('tasks.to_period')}
                            </Button>
                        </>
                    )}
                </div>
            )}
            {blocks.length === 0 && (
                <p className="text-muted">{t('tasks.none')}</p>
            )}
            {blocks.map((block) => (
                <Period
                    key={block.period?.id ?? 'none'}
                    block={block}
                    isAlone={periods.length === 0}
                    onDrop={
                        dragged === null
                            ? null
                            : () => put([dragged], block.period?.id ?? null)
                    }
                >
                    {block.cards.map((card) => {
                        const isTask = card.type === 'task';
                        const isPicked = chosen.includes(card);

                        return (
                            <li
                                key={keyOf(card)}
                                draggable={canArrange && isTask && !picked}
                                onDragStart={(event) => {
                                    event.dataTransfer.effectAllowed = 'move';
                                    event.dataTransfer.setData(
                                        'text/plain',
                                        card.title,
                                    );
                                    setDragged(card.id);
                                }}
                                onDragEnd={() => setDragged(null)}
                                className={cn(
                                    'grid min-h-14 grid-cols-[2.75rem_minmax(0,1fr)_auto] items-center gap-x-3 py-1 pr-4 pl-1.5 md:grid-cols-[2.75rem_minmax(0,1.6fr)_minmax(0,1fr)_9rem_6.5rem]',
                                    isTask &&
                                        dragged === card.id &&
                                        'opacity-50',
                                )}
                            >
                                {picked ? (
                                    isTask ? (
                                        <Tick
                                            isChecked={isPicked}
                                            label={t('tasks.pick_name', {
                                                name: card.title,
                                            })}
                                            onClick={() =>
                                                setPicked(
                                                    isPicked
                                                        ? picked.filter(
                                                              (id) =>
                                                                  id !==
                                                                  card.id,
                                                          )
                                                        : [...picked, card.id],
                                                )
                                            }
                                        />
                                    ) : (
                                        <span />
                                    )
                                ) : card.can_progress ? (
                                    <Tick
                                        isChecked={card.group === 'done'}
                                        label={t('tasks.is_done', {
                                            name: card.title,
                                        })}
                                        onClick={() =>
                                            onMove(
                                                card,
                                                card.group === 'done'
                                                    ? 'todo'
                                                    : 'done',
                                            )
                                        }
                                    />
                                ) : (
                                    <span />
                                )}
                                <div className="min-w-0">
                                    <Title
                                        card={card}
                                        onOpen={() => onOpen(card.id)}
                                    />
                                    <span className="block text-caption text-muted">
                                        {placeLabel(card)}
                                        <span className="md:hidden">
                                            {' · '}
                                            <Owner card={card} />
                                        </span>
                                    </span>
                                </div>
                                <span
                                    className={cn(
                                        'min-w-0 break-words max-md:hidden',
                                        !card.owner && 'text-muted',
                                    )}
                                >
                                    <Owner card={card} />
                                </span>
                                <span className="justify-self-start max-md:justify-self-end">
                                    <WorkDue work={card} />
                                    {card.deadline &&
                                        (!card.due_date || premiere) && (
                                            <span className="block text-caption text-muted">
                                                {card.due_date
                                                    ? premiereLabel(
                                                          card.due_date,
                                                          premiere!,
                                                      )
                                                    : t('tasks.end_of_period')}
                                            </span>
                                        )}
                                </span>
                                <span className="justify-self-end max-md:hidden">
                                    <WorkStatus
                                        kind={kindOf(card.type)}
                                        work={{ ...card, is_late: false }}
                                    />
                                </span>
                            </li>
                        );
                    })}
                </Period>
            ))}
        </>
    );
}

function Period({
    block: { period, cards, done, isNow, isFinished },
    isAlone,
    onDrop,
    children,
}: {
    block: PeriodBlock;
    /** Without periods there is nothing to tell apart. */
    isAlone: boolean;
    onDrop: (() => void) | null;
    children: ReactNode;
}) {
    const [isOpen, setIsOpen] = useState(!isFinished);
    const [isOver, setIsOver] = useState(false);
    const name = period?.name ?? t(isAlone ? 'tasks.title' : 'tasks.no_period');

    return (
        <section
            aria-label={name}
            onDragOver={(event) => {
                if (onDrop) {
                    event.preventDefault();
                    setIsOver(true);
                }
            }}
            onDragLeave={(event) => {
                if (
                    !event.currentTarget.contains(event.relatedTarget as Node)
                ) {
                    setIsOver(false);
                }
            }}
            onDrop={(event) => {
                event.preventDefault();
                setIsOver(false);
                onDrop?.();
            }}
        >
            <h2>
                <button
                    type="button"
                    aria-expanded={isOpen}
                    onClick={() => setIsOpen(!isOpen)}
                    className="flex min-h-11 flex-wrap items-center gap-x-2.5 gap-y-1 text-left"
                >
                    <ChevronRight
                        aria-hidden="true"
                        className={cn('size-4', isOpen && 'rotate-90')}
                    />
                    <span className="font-serif text-lg font-semibold break-words">
                        {name}
                    </span>
                    {isNow && <Pill tone="positive">{t('tasks.now')}</Pill>}
                    <span className="text-small text-muted">
                        {[
                            period && spanLabel(period),
                            t('tasks.done_of', { done, total: cards.length }),
                        ]
                            .filter(Boolean)
                            .join(' · ')}
                    </span>
                </button>
            </h2>
            {isOpen && (
                <ul
                    className={cn(
                        'min-h-14 divide-y-1 divide-soft rounded-md border bg-surface',
                        onDrop && isOver && 'outline-2 outline-green-bright',
                    )}
                >
                    {children}
                </ul>
            )}
        </section>
    );
}

function Tick({
    isChecked,
    label,
    onClick,
}: {
    isChecked: boolean;
    label: string;
    onClick: () => void;
}) {
    return (
        <button
            type="button"
            role="checkbox"
            aria-checked={isChecked}
            aria-label={label}
            onClick={onClick}
            className="flex size-11 items-center justify-center rounded-sm -outline-offset-2"
        >
            <CheckMark isChecked={isChecked} />
        </button>
    );
}

function Owner({ card }: { card: WorkCard }) {
    return (
        card.owner ??
        (card.previous?.owner
            ? t('tasks.nobody_before', { name: card.previous.owner })
            : t('work.nobody'))
    );
}

function Title({ card, onOpen }: { card: WorkCard; onOpen: () => void }) {
    const className = cn(
        'block w-full pt-1.5 text-left break-words hover:underline',
        card.group === 'done' ? 'text-muted line-through' : 'font-semibold',
    );

    return card.type === 'task' ? (
        <button type="button" onClick={onOpen} className={className}>
            {card.title}
        </button>
    ) : (
        <Link href={card.url} draggable={false} className={className}>
            {card.title}
        </Link>
    );
}
