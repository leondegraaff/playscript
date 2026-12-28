import { Link, router, usePage } from '@inertiajs/react';
import { toast } from 'sonner';
import Pill from '@/components/pill';
import PlanningPage from '@/components/planning-page';
import { Button } from '@/components/ui/button';
import { formatMoment } from '@/lib/dates';
import { t } from '@/lib/i18n';
import { dayLabel, partLabel } from '@/lib/planning';
import { cn } from '@/lib/utils';
import { cancellations as index } from '@/routes/productions/planning';
import { update } from '@/routes/productions/planning/cancellations';
import { edit } from '@/routes/productions/planning/events';
import type { EventKind, PlanningMember, SceneReadiness } from '@/types';

type Cancellation = {
    id: number;
    member: PlanningMember;
    responded_at: string;
    is_open: boolean;
    event: {
        id: number;
        date: string;
        start_time: string;
        kind: EventKind;
        label: string;
    };
};

type Chosen = Cancellation & {
    reason: string;
    email: string | null;
    can_edit: boolean;
    earlier: number;
    impact: {
        scenes: (SceneReadiness & {
            id: number;
            start_time: string;
            label: string;
            title: string;
            is_hit: boolean;
        })[];
        only_for: string[];
        called: number;
    };
};

export default function Cancellations({
    cancellations,
    chosen,
}: {
    cancellations: Cancellation[];
    chosen: Chosen | null;
}) {
    const production = usePage().props.currentProduction;

    if (!production) {
        return null;
    }

    const { slug } = production;

    return (
        <PlanningPage title={t('planning.cancellations')}>
            {!chosen && (
                <p className="text-muted">{t('cancellations.empty')}</p>
            )}
            {chosen && (
                <div className="grid items-start gap-4 lg:grid-cols-[18rem_minmax(0,1fr)]">
                    <ul className="grid gap-1 rounded-lg border bg-surface p-2">
                        {cancellations.map((row) => (
                            <li key={row.id}>
                                <Link
                                    href={index(slug, {
                                        query: { cancellation: row.id },
                                    })}
                                    preserveScroll
                                    aria-current={
                                        row.id === chosen.id
                                            ? 'true'
                                            : undefined
                                    }
                                    className={cn(
                                        'block rounded-md px-3 py-2',
                                        row.id === chosen.id
                                            ? 'bg-tint'
                                            : 'hover:bg-soft',
                                    )}
                                >
                                    <span className="flex items-baseline justify-between gap-2">
                                        <span className="font-semibold">
                                            {row.member.name}
                                        </span>
                                        <span className="text-caption text-muted">
                                            {row.is_open
                                                ? formatMoment(row.responded_at)
                                                : t('cancellations.handled')}
                                        </span>
                                    </span>
                                    <span className="block text-small text-muted">
                                        {`${dayLabel(row.event.date)} · ${t(`event_kind.${row.event.kind}`)}`}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                    <ChosenCancellation production={slug} row={chosen} />
                </div>
            )}
        </PlanningPage>
    );
}

function ChosenCancellation({
    production,
    row,
}: {
    production: string;
    row: Chosen;
}) {
    const { member, event, impact } = row;
    const hit = impact.scenes.filter(({ is_hit }) => is_hit);
    const facts = [
        [
            t('cancellations.called'),
            impact.called === 1
                ? t('schedule.people_one')
                : t('schedule.people_many', { count: impact.called }),
        ],
        hit.length > 0 && [
            t('cancellations.only_for', {
                scenes: hit.map(({ label }) => label).join(', '),
            }),
            impact.only_for.join(', ') || t('cancellations.nobody'),
        ],
        [
            t('cancellations.earlier'),
            row.earlier === 0
                ? t('cancellations.never')
                : t('cancellations.times', { count: row.earlier }),
        ],
    ].filter((fact) => fact !== false);

    return (
        <section className="grid min-w-0 gap-4 rounded-lg border bg-surface p-4 md:p-5">
            <div className="flex items-start justify-between gap-3">
                <h2 className="text-lg font-bold">
                    {`${member.name} · ${partLabel(member)}`}
                    <span className="block text-ui font-normal text-muted">
                        {t('cancellations.about', {
                            event: `${event.label}, ${dayLabel(event.date)}, ${event.start_time}`,
                            moment: formatMoment(row.responded_at),
                        })}
                    </span>
                </h2>
                <Pill tone={row.is_open ? 'negative' : 'quiet'}>
                    {t(
                        row.is_open
                            ? 'cancellations.open'
                            : 'cancellations.handled',
                    )}
                </Pill>
            </div>
            <p className="rounded-md bg-ground px-3 py-2">{row.reason}</p>

            {impact.scenes.length > 0 && (
                <div className="overflow-x-auto">
                    <table className="w-full text-left">
                        <caption className="mb-1 text-left font-bold">
                            {t('cancellations.scenes')}
                        </caption>
                        <thead>
                            <tr className="border-b-1 border-soft text-caption text-muted">
                                {(
                                    [
                                        'time',
                                        'scene',
                                        'players',
                                        'missing',
                                        'status',
                                    ] as const
                                ).map((column) => (
                                    <th
                                        key={column}
                                        scope="col"
                                        className="py-2 pr-4"
                                    >
                                        {t(`cancellations.column.${column}`)}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y-1 divide-soft">
                            {impact.scenes.map((scene) => (
                                <tr
                                    key={scene.id}
                                    className="[&>td]:py-2 [&>td]:pr-4"
                                >
                                    <td className="text-muted">
                                        {scene.start_time}
                                    </td>
                                    <td className="font-semibold">
                                        {`${t('event.scene_label', { number: scene.label })} · ${scene.title}`}
                                    </td>
                                    <td className="whitespace-nowrap">
                                        {t('cancellations.count', {
                                            count: scene.available,
                                            total: scene.total,
                                        })}
                                    </td>
                                    <td>
                                        {scene.missing
                                            .flatMap(({ roles }) => roles)
                                            .join(', ')}
                                    </td>
                                    <td>
                                        <Pill
                                            tone={
                                                scene.missing.length === 0
                                                    ? 'positive'
                                                    : 'negative'
                                            }
                                        >
                                            {t(
                                                scene.missing.length === 0
                                                    ? 'readiness.complete'
                                                    : 'cancellations.incomplete',
                                            )}
                                        </Pill>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            <dl className="flex flex-wrap gap-x-8 gap-y-3 border-b-1 border-soft pb-4">
                {facts.map(([label, value]) => (
                    <div key={label}>
                        <dt className="text-small text-muted">{label}</dt>
                        <dd className="font-semibold">{value}</dd>
                    </div>
                ))}
            </dl>

            <div className="flex flex-wrap gap-2">
                {row.can_edit && (
                    <Button asChild>
                        <Link href={edit({ production, event: event.id })}>
                            {t('cancellations.change_event')}
                        </Link>
                    </Button>
                )}
                <Button
                    variant="outline"
                    onClick={() =>
                        router.put(
                            update.url({ production, eventAttendee: row.id }),
                            { handled: row.is_open },
                            {
                                preserveScroll: true,
                                onError: () =>
                                    toast.error(
                                        t('common.something_went_wrong'),
                                    ),
                            },
                        )
                    }
                >
                    {t(
                        row.is_open
                            ? 'cancellations.leave'
                            : 'cancellations.reopen',
                    )}
                </Button>
                {row.email && (
                    <Button variant="outline" asChild>
                        <a href={`mailto:${row.email}`}>
                            {t('cancellations.message', { name: member.name })}
                        </a>
                    </Button>
                )}
            </div>
        </section>
    );
}
