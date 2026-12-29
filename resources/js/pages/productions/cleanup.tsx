import { Head, router, usePage, usePoll } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import CheckMark from '@/components/check-mark';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import type { SharedJob } from '@/lib/cleanup';
import { shareOut } from '@/lib/cleanup';
import { t } from '@/lib/i18n';
import { longDayLabel } from '@/lib/planning';
import { cn } from '@/lib/utils';
import { done, help } from '@/routes/productions/cleanup';

const POLL_MS = 10_000;

// Quick ticks after each other all count.
const visit = {
    async: true,
    preserveScroll: true,
    preserveState: true,
    onError: () => {
        toast.error(t('common.something_went_wrong'));
    },
};

/** The shared list, for a phone in one hand and a broom in the other. */
export default function SharedCleanup({
    event,
    jobs,
}: {
    event: { id: number; date: string; label: string };
    jobs: SharedJob[];
}) {
    const production = usePage().props.currentProduction;
    usePoll(POLL_MS, {
        only: ['jobs'],
        showProgress: false,
        onNetworkError: () => false,
    });

    if (!production) {
        return null;
    }

    const { slug } = production;
    const parts = shareOut(jobs);
    const next = parts.own.find(({ is_done }) => !is_done);
    const tick = ({ id, is_done }: SharedJob) =>
        router.put(
            done({ production: slug, cleanupJob: id }),
            { is_done: !is_done },
            visit,
        );
    const join = ({ id }: SharedJob, isOn: boolean) =>
        router.put(
            help({ production: slug, cleanupJob: id }),
            { is_on: isOn },
            visit,
        );
    const rows = (list: SharedJob[], canHelp = false) =>
        list.map((job) => (
            <li key={job.id} className="flex items-center gap-2 py-1.5 pr-3">
                <button
                    type="button"
                    role="checkbox"
                    aria-checked={job.is_done}
                    onClick={() => tick(job)}
                    className="flex min-h-11 min-w-0 flex-1 items-center gap-3 rounded-sm px-3 text-left -outline-offset-2"
                >
                    <CheckMark isChecked={job.is_done} />
                    <span className="min-w-0 break-words">
                        <span
                            className={cn(
                                'block font-semibold',
                                job.is_done && 'text-muted line-through',
                            )}
                        >
                            {job.title}
                        </span>
                        {[
                            job.names.join(', ') ||
                                (canHelp && t('cleanup.nobody')),
                            job.destination,
                            job.extra,
                        ]
                            .filter(Boolean)
                            .map((line, index) => (
                                <span
                                    key={index}
                                    className="block text-small text-muted"
                                >
                                    {line}
                                </span>
                            ))}
                    </span>
                </button>
                {canHelp && (
                    <Button
                        variant="outline"
                        aria-label={t('cleanup.help_with', { name: job.title })}
                        onClick={() => join(job, true)}
                    >
                        {t('cleanup.help')}
                    </Button>
                )}
            </li>
        ));

    return (
        <>
            <Head title={t('cleanup.title')} />
            <PageHeader
                title={t('cleanup.title')}
                subtitle={`${longDayLabel(event.date)} · ${event.label}`}
            />
            <div className="flex w-full max-w-2xl flex-col gap-6">
                {parts.own.length > 0 && (
                    <section className="flex flex-col gap-3">
                        <Heading>
                            {t(
                                parts.own.length === 1
                                    ? 'cleanup.your_one'
                                    : 'cleanup.your_many',
                            )}
                        </Heading>
                        {parts.own.map((job) => (
                            <article
                                key={job.id}
                                className="flex flex-col gap-1 rounded-lg border bg-surface p-5"
                            >
                                <h3
                                    id={`job-${job.id}`}
                                    className="font-serif text-title-mobile font-semibold break-words"
                                >
                                    <span
                                        className={cn(
                                            job.is_done &&
                                                'text-muted line-through',
                                        )}
                                    >
                                        {job.title}
                                    </span>
                                </h3>
                                {job.destination && (
                                    <p className="text-lg break-words">
                                        {job.destination}
                                    </p>
                                )}
                                {job.extra && (
                                    <p className="break-words whitespace-pre-line text-muted">
                                        {job.extra}
                                    </p>
                                )}
                                {job.names.length > 1 && (
                                    <p className="text-small text-muted">
                                        {job.names.join(', ')}
                                    </p>
                                )}
                                <div className="mt-3 flex flex-wrap gap-2">
                                    <Button
                                        variant={
                                            job === next ? 'default' : 'outline'
                                        }
                                        className="flex-1"
                                        aria-describedby={`job-${job.id}`}
                                        onClick={() => tick(job)}
                                    >
                                        {t(
                                            job.is_done
                                                ? 'cleanup.undone'
                                                : 'cleanup.done',
                                        )}
                                    </Button>
                                    {job.is_helping && !job.is_done && (
                                        <Button
                                            variant="outline"
                                            onClick={() => join(job, false)}
                                        >
                                            {t('cleanup.unhelp')}
                                        </Button>
                                    )}
                                </div>
                            </article>
                        ))}
                    </section>
                )}
                <Part title={t('cleanup.together')}>
                    {rows(parts.together)}
                </Part>
                <Part title={t('cleanup.help_needed')}>
                    {rows(parts.help, true)}
                </Part>
                <Part title={t('cleanup.at_last')}>{rows(parts.last)}</Part>
                <Part title={t('cleanup.finished')}>
                    {rows(parts.finished)}
                </Part>
            </div>
        </>
    );
}

const Heading = ({ children }: { children: ReactNode }) => (
    <h2 className="text-caption font-semibold tracking-wide text-muted uppercase">
        {children}
    </h2>
);

function Part({ title, children }: { title: string; children: ReactNode[] }) {
    return (
        children.length > 0 && (
            <section className="flex flex-col gap-2.5">
                <Heading>{title}</Heading>
                <ul className="divide-y-1 divide-soft rounded-lg border bg-surface">
                    {children}
                </ul>
            </section>
        )
    );
}
