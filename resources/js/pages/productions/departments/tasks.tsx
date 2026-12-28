import { Link, router, usePage } from '@inertiajs/react';
import { Ellipsis } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import DepartmentsPage from '@/components/departments-page';
import FormDialog from '@/components/form-dialog';
import GroupFilter from '@/components/group-filter';
import Pill from '@/components/pill';
import TaskDetail from '@/components/task-detail';
import TaskFields from '@/components/task-fields';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import WorkDue from '@/components/work-due';
import { useOpened } from '@/hooks/use-opened';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { euro } from '@/lib/work';
import * as taskRoutes from '@/routes/productions/tasks';
import { update as updateStatus } from '@/routes/productions/work';
import type {
    CustomRole,
    Department,
    HelperOption,
    WorkCard,
    WorkGroup,
    WorkOwner,
} from '@/types';

const groups: WorkGroup[] = ['todo', 'doing', 'done'];

type Columns = Record<WorkGroup, { total: number; cards: WorkCard[] }>;

const keyOf = ({ type, id }: WorkCard) => `${type}:${id}`;

export default function Tasks({
    columns,
    counts,
    costs,
    departments,
    filter,
    linked,
    members,
    helperOptions,
    customRoles,
}: {
    /** Of what is done only the last ones; the total counts all. */
    columns: Columns;
    counts: { total: number; late: number; unowned: number };
    costs: {
        departments: Partial<Record<Department | 'general', number>>;
        total: number;
    };
    departments: Department[];
    filter: {
        department: Department | null;
        mine: boolean;
        only: 'late' | 'unowned' | null;
    };
    /** The task that a link opens, on the board or not. */
    linked: WorkCard | null;
    members: WorkOwner[];
    /** None for whoever cannot choose. */
    helperOptions: HelperOption[];
    customRoles: CustomRole[];
}) {
    const production = usePage().props.currentProduction;
    const [dragged, setDragged] = useState<WorkCard | null>(null);
    const [target, setTarget] = useState<WorkGroup | null>(null);
    /** For who cannot see the card go. */
    const [announced, setAnnounced] = useState('');
    const tasks = [
        ...groups.flatMap((group) => columns[group].cards),
        ...(linked ? [linked] : []),
    ].filter(({ type }) => type === 'task');
    const { opened, open, close } = useOpened(tasks);

    if (!production) {
        return null;
    }

    const { slug } = production;
    const move = (card: WorkCard, group: WorkGroup) =>
        router.put(
            updateStatus({ production: slug, type: card.type, id: card.id }),
            { group },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    setAnnounced(
                        t('tasks.moved', {
                            name: card.title,
                            column: t(`tasks.column.${group}`),
                        }),
                    );
                    // The keyboard goes on where the card went.
                    requestAnimationFrame(() =>
                        document.getElementById(`move-${keyOf(card)}`)?.focus({
                            preventScroll: true,
                        }),
                    );
                },
                onError: (errors) =>
                    toast.error(
                        Object.values(errors)[0] ??
                            t('common.something_went_wrong'),
                    ),
            },
        );
    const choose = (key: string) =>
        router.get(
            taskRoutes.index.url(slug, {
                query:
                    key === 'mine'
                        ? { mine: 1 }
                        : key === 'all'
                          ? {}
                          : key === filter.only
                            ? { only: key }
                            : { department: key },
            }),
            {},
            { preserveScroll: true, preserveState: true, replace: true },
        );
    const known = [...departments, 'general' as const].filter(
        (key) =>
            costs.departments[key] !== undefined &&
            (key !== 'general' || costs.departments[key] > 0),
    );

    return (
        <DepartmentsPage
            title={t('tasks.title')}
            subtitle={[
                counts.total === 1
                    ? t('tasks.count_one')
                    : t('tasks.count_many', { count: counts.total }),
                counts.late > 0 && t('tasks.late', { count: counts.late }),
                counts.unowned > 0 &&
                    t('tasks.unowned', { count: counts.unowned }),
            ]}
            actions={
                <FormDialog
                    title={t('tasks.new')}
                    submitLabel={t('common.add')}
                    trigger={<Button>{t('tasks.new')}</Button>}
                    form={taskRoutes.store.form(slug)}
                    fields={(errors) => (
                        <TaskFields
                            members={members}
                            helperOptions={helperOptions}
                            customRoles={customRoles}
                            errors={errors}
                        />
                    )}
                />
            }
        >
            <div className="flex flex-wrap gap-2">
                <GroupFilter
                    groups={[
                        { key: 'all', label: t('tasks.all') },
                        ...departments.map((key) => ({
                            key,
                            label: t(`department.${key}`),
                        })),
                        { key: 'mine', label: t('tasks.mine') },
                        // Only after a link from the overview.
                        ...(filter.only
                            ? [
                                  {
                                      key: filter.only,
                                      label: t(`overview.${filter.only}`),
                                  },
                              ]
                            : []),
                    ]}
                    chosen={
                        filter.only ??
                        (filter.mine ? 'mine' : (filter.department ?? 'all'))
                    }
                    onChoose={choose}
                />
            </div>
            {known.length > 0 && (
                <dl className="flex flex-wrap gap-x-6 gap-y-1 text-small">
                    {known.map((key) => (
                        <div key={key} className="flex gap-1.5">
                            <dt className="text-muted">
                                {key === 'general'
                                    ? t('tasks.general')
                                    : t(`department.${key}`)}
                            </dt>
                            <dd className="font-semibold">
                                {euro(costs.departments[key] ?? 0)}
                            </dd>
                        </div>
                    ))}
                    {known.length > 1 && (
                        <div className="flex gap-1.5">
                            <dt className="text-muted">{t('tasks.total')}</dt>
                            <dd className="font-semibold">
                                {euro(costs.total)}
                            </dd>
                        </div>
                    )}
                </dl>
            )}
            <p role="status" className="sr-only">
                {announced}
            </p>
            <div className="grid items-start gap-4 md:grid-cols-3">
                {groups.map((group) => (
                    <section
                        key={group}
                        aria-labelledby={`column-${group}`}
                        onDragOver={(event) => {
                            if (dragged) {
                                event.preventDefault();
                                setTarget(group);
                            }
                        }}
                        onDrop={(event) => {
                            event.preventDefault();

                            if (dragged && dragged.group !== group) {
                                move(dragged, group);
                            }

                            setDragged(null);
                            setTarget(null);
                        }}
                        className={cn(
                            'flex min-w-0 flex-col gap-2.5 rounded-lg bg-soft p-3',
                            target === group &&
                                dragged?.group !== group &&
                                'outline-2 outline-green-bright',
                        )}
                    >
                        <div className="flex justify-between gap-3 px-1">
                            <h2
                                id={`column-${group}`}
                                className="font-semibold"
                            >
                                {t(`tasks.column.${group}`)}
                            </h2>
                            <span>{columns[group].total}</span>
                        </div>
                        {columns[group].cards.length > 0 && (
                            <ul className="flex flex-col gap-2.5">
                                {columns[group].cards.map((card) => (
                                    <li
                                        key={keyOf(card)}
                                        draggable={card.can_progress}
                                        onDragStart={(event) => {
                                            event.dataTransfer.effectAllowed =
                                                'move';
                                            event.dataTransfer.setData(
                                                'text/plain',
                                                card.title,
                                            );
                                            setDragged(card);
                                        }}
                                        onDragEnd={() => {
                                            setDragged(null);
                                            setTarget(null);
                                        }}
                                        className={cn(
                                            'rounded-md border bg-surface',
                                            card.can_progress && 'cursor-grab',
                                            dragged?.id === card.id &&
                                                dragged.type === card.type &&
                                                'opacity-50',
                                        )}
                                    >
                                        <Card
                                            card={card}
                                            onOpen={() => open(card.id)}
                                            onMove={(to) => move(card, to)}
                                        />
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                ))}
            </div>
            {opened && (
                <TaskDetail
                    key={opened.id}
                    production={slug}
                    task={opened}
                    members={members}
                    helperOptions={helperOptions}
                    customRoles={customRoles}
                    onClose={close}
                />
            )}
        </DepartmentsPage>
    );
}

function Card({
    card,
    onOpen,
    onMove,
}: {
    card: WorkCard;
    onOpen: () => void;
    onMove: (group: WorkGroup) => void;
}) {
    const title =
        'flex min-h-11 w-full min-w-0 items-center text-left font-semibold break-words hover:underline';

    return (
        <div className="px-3 pb-3">
            <div className="flex items-start gap-1">
                {card.type !== 'task' ? (
                    <Link href={card.url} draggable={false} className={title}>
                        {card.title}
                    </Link>
                ) : (
                    <button type="button" onClick={onOpen} className={title}>
                        {card.title}
                    </button>
                )}
                {card.can_progress && (
                    <DropdownMenu>
                        <DropdownMenuTrigger
                            id={`move-${keyOf(card)}`}
                            aria-label={t('tasks.move', { name: card.title })}
                            className="-mr-2 flex size-11 shrink-0 items-center justify-center rounded-sm text-muted -outline-offset-2 hover:text-ink"
                        >
                            <Ellipsis className="size-4" aria-hidden="true" />
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                            {groups
                                .filter((group) => group !== card.group)
                                .map((group) => (
                                    <DropdownMenuItem
                                        key={group}
                                        onSelect={() => onMove(group)}
                                    >
                                        {t('tasks.move_to', {
                                            column: t(`tasks.column.${group}`),
                                        })}
                                    </DropdownMenuItem>
                                ))}
                        </DropdownMenuContent>
                    </DropdownMenu>
                )}
            </div>
            <p className="flex flex-wrap gap-1.5">
                <Pill tone="outline">
                    {card.department
                        ? t(`department.${card.department}`)
                        : t('tasks.general')}
                </Pill>
                {card.scenes && (
                    <span className="self-center text-small text-muted">
                        {card.scenes}
                    </span>
                )}
            </p>
            <p className="mt-2 flex flex-wrap items-center justify-between gap-x-3 gap-y-1 text-small">
                <span className="text-muted">
                    {card.owner ?? t('work.nobody')}
                    {card.helpers && card.helpers.length > 0 && (
                        <span
                            className="ml-1.5"
                            title={card.helpers
                                .map(({ display_name }) => display_name)
                                .join(', ')}
                        >
                            {card.helpers.length === 1
                                ? t('tasks.helpers_one')
                                : t('tasks.helpers_many', {
                                      count: card.helpers.length,
                                  })}
                        </span>
                    )}
                </span>
                <WorkDue work={card} />
                {card.cost_cents ? (
                    <strong>{euro(card.cost_cents)}</strong>
                ) : null}
            </p>
        </div>
    );
}
