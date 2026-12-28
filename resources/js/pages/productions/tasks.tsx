import { Head, Link, router, usePage } from '@inertiajs/react';
import { toast } from 'sonner';
import CheckMark from '@/components/check-mark';
import FormDialog from '@/components/form-dialog';
import PageHeader from '@/components/page-header';
import Pill from '@/components/pill';
import TaskDetail from '@/components/task-detail';
import TaskFields from '@/components/task-fields';
import { Button } from '@/components/ui/button';
import WorkDue from '@/components/work-due';
import { useOpened } from '@/hooks/use-opened';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { euro } from '@/lib/work';
import { store } from '@/routes/productions/tasks';
import { update as updateStatus } from '@/routes/productions/work';
import type { CustomRole, HelperOption, WorkCard, WorkOwner } from '@/types';

/** Everything someone does, whatever department it is for. */
export default function MyTasks({
    open: todo,
    done,
    members,
    helperOptions,
    customRoles,
}: {
    open: WorkCard[];
    done: WorkCard[];
    members: WorkOwner[];
    /** None for whoever cannot choose. */
    helperOptions: HelperOption[];
    customRoles: CustomRole[];
}) {
    const production = usePage().props.currentProduction;
    const { opened, open, close } = useOpened(
        [...todo, ...done].filter(({ type }) => type === 'task'),
    );

    if (!production) {
        return null;
    }

    const { slug, member } = production;
    const late = todo.filter(({ is_late }) => is_late).length;
    const list = (cards: WorkCard[]) => (
        <ul className="flex flex-col gap-2.5">
            {cards.map((card) => (
                <li
                    key={`${card.type}:${card.id}`}
                    className="flex items-center gap-1 rounded-lg border bg-surface py-1.5 pr-4 pl-2"
                >
                    {!card.can_progress ? (
                        <span className="flex size-11 shrink-0" />
                    ) : (
                        <button
                            type="button"
                            role="checkbox"
                            aria-checked={card.group === 'done'}
                            aria-label={t('tasks.is_done', {
                                name: card.title,
                            })}
                            onClick={() =>
                                router.put(
                                    updateStatus({
                                        production: slug,
                                        type: card.type,
                                        id: card.id,
                                    }),
                                    {
                                        group:
                                            card.group === 'done'
                                                ? 'todo'
                                                : 'done',
                                    },
                                    {
                                        preserveScroll: true,
                                        preserveState: true,
                                        onError: () =>
                                            toast.error(
                                                t(
                                                    'common.something_went_wrong',
                                                ),
                                            ),
                                    },
                                )
                            }
                            className="flex size-11 shrink-0 items-center justify-center rounded-sm -outline-offset-2"
                        >
                            <CheckMark isChecked={card.group === 'done'} />
                        </button>
                    )}
                    <div className="min-w-0 flex-1">
                        <Title card={card} onOpen={() => open(card.id)} />
                        {card.group !== 'done' && (
                            <p className="flex flex-wrap items-center gap-2 pb-2">
                                <Pill tone="outline">
                                    {card.department
                                        ? t(`department.${card.department}`)
                                        : t('tasks.general')}
                                </Pill>
                                {card.is_helper && (
                                    <span className="text-small text-muted">
                                        {card.owner
                                            ? t('tasks.with', {
                                                  name: card.owner,
                                              })
                                            : t('tasks.helping')}
                                    </span>
                                )}
                                <WorkDue work={card} />
                                {card.cost_cents ? (
                                    <strong className="text-small">
                                        {euro(card.cost_cents)}
                                    </strong>
                                ) : null}
                            </p>
                        )}
                    </div>
                </li>
            ))}
        </ul>
    );

    return (
        <>
            <Head title={t('tasks.mine')} />
            <PageHeader
                title={t('tasks.mine')}
                subtitle={`${member.display_name} · ${[
                    t('tasks.open', { count: todo.length }),
                    ...(late > 0 ? [t('tasks.late', { count: late })] : []),
                ].join(', ')}`}
            />
            <div className="flex w-full max-w-2xl flex-1 flex-col gap-4">
                {todo.length + done.length === 0 && (
                    <p className="text-muted">{t('tasks.empty')}</p>
                )}
                {todo.length > 0 && list(todo)}
                {done.length > 0 && (
                    <section
                        aria-labelledby="done"
                        className="flex flex-col gap-2.5"
                    >
                        <h2
                            id="done"
                            className="text-caption font-semibold tracking-wide text-muted uppercase"
                        >
                            {t('tasks.column.done')}
                        </h2>
                        {list(done)}
                    </section>
                )}
                <FormDialog
                    title={t('tasks.add')}
                    submitLabel={t('common.add')}
                    trigger={
                        <Button className="max-md:mt-auto max-md:w-full md:self-start">
                            {t('tasks.add')}
                        </Button>
                    }
                    form={store.form(slug)}
                    fields={(errors) => (
                        <TaskFields
                            members={members}
                            helperOptions={helperOptions}
                            customRoles={customRoles}
                            errors={errors}
                        />
                    )}
                />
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
        </>
    );
}

function Title({ card, onOpen }: { card: WorkCard; onOpen: () => void }) {
    const className = cn(
        'flex min-h-11 w-full items-center text-left break-words hover:underline',
        card.group === 'done' ? 'text-muted line-through' : 'font-semibold',
    );

    return card.type !== 'task' ? (
        <Link href={card.url} className={className}>
            {card.title}
        </Link>
    ) : (
        <button type="button" onClick={onOpen} className={className}>
            {card.title}
        </button>
    );
}
