import { router, usePage, usePoll } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Pencil, Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
import ConfirmDialog from '@/components/confirm-dialog';
import DepartmentsPage from '@/components/departments-page';
import Field from '@/components/field';
import FormDialog from '@/components/form-dialog';
import Pill from '@/components/pill';
import ShowDaySelect from '@/components/show-day-select';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input, Select, Textarea } from '@/components/ui/input';
import { useReorder } from '@/hooks/use-reorder';
import type { CleanupJob, CleanupPerson } from '@/lib/cleanup';
import { divide, hasNobody } from '@/lib/cleanup';
import { t } from '@/lib/i18n';
import { dayLabel } from '@/lib/planning';
import { cn } from '@/lib/utils';
import * as cleanup from '@/routes/productions/cleanup';
import { show as print } from '@/routes/productions/print';
import type { ShowDay } from '@/types';

type Source = {
    id: number;
    /** When it is not this one. */
    production: string | null;
    date: string;
    count: number;
};

const visit = {
    preserveScroll: true,
    preserveState: true,
    onError: (errors: Record<string, string>) => {
        toast.error(
            Object.values(errors)[0] ?? t('common.something_went_wrong'),
        );
    },
};

const POLL_MS = 10_000;

const countLabel = (count: number) =>
    count === 1 ? t('cleanup.jobs_one') : t('cleanup.jobs_many', { count });

export default function Cleanup({
    days,
    event,
    is_shared: isShared,
    jobs,
    people,
    sources,
}: {
    days: ShowDay[];
    event: number | null;
    /** From then on everybody sees it. */
    is_shared: boolean;
    jobs: CleanupJob[];
    people: CleanupPerson[];
    sources: Source[];
}) {
    const production = usePage().props.currentProduction;
    const [chosenId, setChosenId] = useState<number | null>(null);
    const move = (from: number, to: number) => {
        const ids = jobs.map(({ id }) => id);
        ids.splice(to, 0, ...ids.splice(from, 1));
        router.put(
            cleanup.order(production?.slug ?? ''),
            { event_id: event, jobs: ids },
            visit,
        );
    };
    const reorder = useReorder(move);
    // Others tick and help meanwhile.
    usePoll(POLL_MS, {
        only: ['jobs'],
        showProgress: false,
        onNetworkError: () => false,
    });

    if (!production) {
        return null;
    }

    const { slug } = production;
    const canChange = production.can.arrange_work;
    const chosen = jobs.findIndex(({ id }) => id === chosenId);
    const names = new Map(people.map((person) => [person.id, person]));
    const without = jobs.filter(hasNobody).length;
    const panel = canChange && jobs[chosen] && (
        <Panel
            key={jobs[chosen].id}
            production={slug}
            job={jobs[chosen]}
            jobs={jobs}
            people={people}
            index={chosen}
            onMove={(by) => move(chosen, chosen + by)}
        />
    );

    return (
        <DepartmentsPage
            title={t('cleanup.title')}
            subtitle={[
                jobs.length > 0 && countLabel(jobs.length),
                without > 0 && t('cleanup.without', { count: without }),
            ]}
            actions={
                event !== null && (
                    <>
                        {canChange && sources.length > 0 && (
                            <TakeOver
                                production={slug}
                                event={event}
                                sources={sources}
                            />
                        )}
                        {jobs.length > 0 && (
                            <Button asChild variant="outline">
                                <a
                                    href={print.url(
                                        {
                                            production: slug,
                                            document: 'cleanup',
                                        },
                                        { query: { event } },
                                    )}
                                >
                                    {t('print.title')}
                                </a>
                            </Button>
                        )}
                        {canChange && !isShared && jobs.length > 0 && (
                            <ConfirmDialog
                                title={t('cleanup.share_title')}
                                description={t('cleanup.share_confirm')}
                                confirmLabel={t('cleanup.share')}
                                confirmVariant="default"
                                onConfirm={() =>
                                    router.post(
                                        cleanup.share(slug),
                                        { event_id: event },
                                        visit,
                                    )
                                }
                            >
                                <Button variant="outline">
                                    {t('cleanup.share')}
                                </Button>
                            </ConfirmDialog>
                        )}
                        {canChange && (
                            <FormDialog
                                title={t('cleanup.new')}
                                submitLabel={t('common.add')}
                                trigger={<Button>{t('cleanup.new')}</Button>}
                                form={cleanup.store.form(slug)}
                                fields={(errors) => (
                                    <>
                                        <input
                                            type="hidden"
                                            name="event_id"
                                            value={event}
                                        />
                                        <JobFields errors={errors} />
                                    </>
                                )}
                            />
                        )}
                    </>
                )
            }
        >
            {event === null ? (
                <p className="text-muted">{t('checks.no_days')}</p>
            ) : (
                <>
                    <div className="flex flex-wrap items-center gap-4">
                        <ShowDaySelect
                            days={days}
                            value={event}
                            onChange={(id) =>
                                router.get(
                                    cleanup.index.url(slug, {
                                        query: { event: id },
                                    }),
                                    {},
                                    { ...visit, replace: true },
                                )
                            }
                        />
                        {isShared && (
                            <>
                                <Pill tone="positive">
                                    {t('cleanup.shared')}
                                </Pill>
                                <TextLink
                                    href={cleanup.show({
                                        production: slug,
                                        event,
                                    })}
                                >
                                    {t('cleanup.open_list')}
                                </TextLink>
                            </>
                        )}
                    </div>
                    {jobs.length === 0 && (
                        <p className="text-muted">{t('cleanup.empty')}</p>
                    )}
                    <div
                        className={cn(
                            'grid items-start gap-6',
                            panel && 'lg:grid-cols-[minmax(0,1fr)_22rem]',
                        )}
                    >
                        {jobs.length > 0 && (
                            <ol className="divide-y-1 divide-soft rounded-md border bg-surface">
                                {jobs.map((job, index) => (
                                    <li
                                        key={job.id}
                                        draggable={canChange}
                                        {...reorder.handlers(index)}
                                        className={cn(
                                            index === chosen && 'bg-soft',
                                            reorder.isDragged(index) &&
                                                'opacity-50',
                                            reorder.isTarget(index) &&
                                                'outline-2 outline-green-bright',
                                        )}
                                    >
                                        <Row
                                            job={job}
                                            names={names}
                                            isChosen={index === chosen}
                                            onChoose={
                                                canChange
                                                    ? () =>
                                                          setChosenId(
                                                              index === chosen
                                                                  ? null
                                                                  : job.id,
                                                          )
                                                    : null
                                            }
                                        />
                                        {index === chosen && panel && (
                                            // On a phone it is right there.
                                            <div className="px-3 pb-3 lg:hidden">
                                                {panel}
                                            </div>
                                        )}
                                    </li>
                                ))}
                            </ol>
                        )}
                        {panel && (
                            <div className="sticky top-4 max-h-[calc(100dvh-2rem)] overflow-y-auto max-lg:hidden">
                                {panel}
                            </div>
                        )}
                    </div>
                </>
            )}
        </DepartmentsPage>
    );
}

function Row({
    job,
    names,
    isChosen,
    onChoose,
}: {
    job: CleanupJob;
    names: Map<number, CleanupPerson>;
    isChosen: boolean;
    onChoose: (() => void) | null;
}) {
    const content = (
        <>
            <span className="min-w-0 font-semibold break-words">
                {job.title}
                {job.is_done && (
                    <span className="ml-2">
                        <Pill tone="positive">{t('cleanup.done')}</Pill>
                    </span>
                )}
            </span>
            <span className="flex min-w-0 flex-wrap gap-1.5">
                {hasNobody(job) && (
                    <Pill tone="quiet">{t('cleanup.nobody')}</Pill>
                )}
                {job.audience !== 'members' && (
                    <Pill tone="outline">{t(`cleanup.${job.audience}`)}</Pill>
                )}
                {job.members.map((id) => {
                    const person = names.get(id);

                    return (
                        person && (
                            <Pill
                                key={id}
                                tone={
                                    person.has_cancelled
                                        ? 'negative'
                                        : 'outline'
                                }
                            >
                                {person.display_name}
                                {person.has_cancelled &&
                                    ` · ${t('cleanup.cancelled')}`}
                            </Pill>
                        )
                    );
                })}
            </span>
            <span className="min-w-0 break-words">
                {job.destination}
                {job.extra && (
                    <span className="block text-small text-muted">
                        {job.extra}
                    </span>
                )}
            </span>
        </>
    );
    const className =
        'grid min-h-14 w-full items-center gap-x-4 gap-y-1 px-4 py-2.5 text-left md:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)_minmax(0,1fr)]';

    return onChoose ? (
        <button
            type="button"
            aria-expanded={isChosen}
            onClick={onChoose}
            className={cn(className, '-outline-offset-2')}
        >
            {content}
        </button>
    ) : (
        <div className={className}>{content}</div>
    );
}

/** Who does it, and everything else about one job. */
function Panel({
    production,
    job,
    jobs,
    people,
    index,
    onMove,
}: {
    production: string;
    job: CleanupJob;
    jobs: CleanupJob[];
    people: CleanupPerson[];
    index: number;
    onMove: (by: -1 | 1) => void;
}) {
    const place = { production, cleanupJob: job.id };
    const { free, busy, others, counts } = divide(jobs, people);
    // Quick clicks after each other all count.
    const quick = { ...visit, async: true };
    const chip = ({ id, display_name, has_cancelled }: CleanupPerson) => {
        const isOn = job.members.includes(id);
        const count = counts.get(id) ?? 0;

        return (
            <Button
                key={id}
                variant={isOn ? 'chosen' : 'outline'}
                aria-pressed={isOn}
                className="max-w-full px-3 font-normal"
                onClick={() =>
                    router.put(
                        cleanup.assign({ ...place, member: id }),
                        { is_on: !isOn },
                        quick,
                    )
                }
            >
                <span className="min-w-0 break-words">
                    {display_name}
                    {count > 1 && ` · ${count}`}
                    {has_cancelled && ` · ${t('cleanup.cancelled')}`}
                </span>
            </Button>
        );
    };

    return (
        <section
            aria-label={job.title}
            className="grid gap-4 rounded-md border bg-paper p-4"
        >
            <div>
                <h2 className="font-serif text-lg font-semibold break-words">
                    {job.title}
                </h2>
                <div className="-ml-3 flex">
                    <Action
                        label={t('cleanup.up')}
                        disabled={index === 0}
                        onClick={() => onMove(-1)}
                    >
                        <ArrowUp aria-hidden="true" />
                    </Action>
                    <Action
                        label={t('cleanup.down')}
                        disabled={index === jobs.length - 1}
                        onClick={() => onMove(1)}
                    >
                        <ArrowDown aria-hidden="true" />
                    </Action>
                    <FormDialog
                        title={t('cleanup.edit')}
                        submitLabel={t('common.save')}
                        trigger={
                            <Action label={t('common.edit')}>
                                <Pencil aria-hidden="true" />
                            </Action>
                        }
                        form={cleanup.update.form(place)}
                        fields={(errors) => (
                            <JobFields job={job} errors={errors} />
                        )}
                    />
                    <ConfirmDialog
                        title={t('common.remove_name', { name: job.title })}
                        description={t('common.irreversible')}
                        onConfirm={() =>
                            router.delete(cleanup.destroy(place), visit)
                        }
                    >
                        <Action label={t('common.remove')}>
                            <Trash2 aria-hidden="true" />
                        </Action>
                    </ConfirmDialog>
                </div>
            </div>
            <div className="flex flex-wrap gap-2">
                {(['everyone', 'last'] as const).map((audience) => {
                    const isOn = job.audience === audience;

                    return (
                        <Button
                            key={audience}
                            variant={isOn ? 'chosen' : 'outline'}
                            aria-pressed={isOn}
                            className="px-3 font-normal"
                            onClick={() =>
                                router.patch(
                                    cleanup.update(place),
                                    { audience: isOn ? 'members' : audience },
                                    quick,
                                )
                            }
                        >
                            {t(`cleanup.${audience}`)}
                        </Button>
                    );
                })}
            </div>
            <People label={t('cleanup.free')} count={free.length}>
                {free.map(chip)}
            </People>
            <People label={t('cleanup.busy')} count={busy.length}>
                {busy.map(chip)}
            </People>
            {others.length > 0 && (
                <details>
                    <summary className="flex min-h-11 cursor-pointer items-center font-semibold">
                        {t('cleanup.others')}
                    </summary>
                    <div className="flex flex-wrap gap-2 pt-2">
                        {others.map(chip)}
                    </div>
                </details>
            )}
        </section>
    );
}

function People({
    label,
    count,
    children,
}: {
    label: string;
    count: number;
    children: ReactNode;
}) {
    return (
        count > 0 && (
            <div>
                <h3 className="mb-2 flex justify-between font-semibold">
                    {label}
                    <span className="font-normal text-muted">{count}</span>
                </h3>
                <div className="flex flex-wrap gap-2">{children}</div>
            </div>
        )
    );
}

function Action({
    label,
    children,
    ...props
}: { label: string; children: ReactNode } & Parameters<typeof Button>[0]) {
    return (
        <Button
            variant="ghost"
            size="icon"
            title={label}
            aria-label={label}
            {...props}
        >
            {children}
        </Button>
    );
}

function JobFields({
    job,
    errors,
}: {
    job?: CleanupJob;
    errors: Record<string, string>;
}) {
    /** Where the inventory is kept. */
    const { places } = usePage<{ places: string[] }>().props;

    return (
        <>
            <Field name="title" label={t('cleanup.what')} error={errors.title}>
                <Input
                    id="title"
                    name="title"
                    maxLength={100}
                    defaultValue={job?.title}
                    required
                />
            </Field>
            <Field
                name="destination"
                label={t('cleanup.where_to')}
                error={errors.destination}
            >
                <Input
                    id="destination"
                    name="destination"
                    list="places"
                    maxLength={100}
                    defaultValue={job?.destination ?? ''}
                />
                <datalist id="places">
                    {places.map((place) => (
                        <option key={place} value={place} />
                    ))}
                </datalist>
            </Field>
            <Field name="extra" label={t('cleanup.extra')} error={errors.extra}>
                <Textarea
                    id="extra"
                    name="extra"
                    maxLength={500}
                    defaultValue={job?.extra ?? ''}
                />
            </Field>
        </>
    );
}

function TakeOver({
    production,
    event,
    sources,
}: {
    production: string;
    event: number;
    sources: Source[];
}) {
    return (
        <FormDialog
            title={t('cleanup.take_over')}
            submitLabel={t('common.add')}
            trigger={
                <Button variant="outline">{t('cleanup.take_over')}</Button>
            }
            form={cleanup.takeOver.form(production)}
            fields={(errors) => (
                <>
                    <input type="hidden" name="event_id" value={event} />
                    <Field
                        name="source"
                        label={t('cleanup.from')}
                        error={errors.source}
                    >
                        <Select id="source" name="source">
                            {sources.map((source) => (
                                <option key={source.id} value={source.id}>
                                    {[
                                        source.production,
                                        `${dayLabel(source.date)} ${source.date.slice(0, 4)}`,
                                        countLabel(source.count),
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </option>
                            ))}
                        </Select>
                    </Field>
                </>
            )}
        />
    );
}
