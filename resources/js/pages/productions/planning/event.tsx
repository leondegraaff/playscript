import { Head, Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import PageHeader from '@/components/page-header';
import Pill from '@/components/pill';
import FittingSlots from '@/components/fitting-slots';
import RespondButtons from '@/components/respond-buttons';
import ShareButton from '@/components/share-button';
import SignupPanel, { Helpers } from '@/components/signup-panel';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { show as cleanup } from '@/routes/productions/cleanup';
import { index as makeup } from '@/routes/productions/makeup';
import { hasCallSheet, longDayLabel, partLabel } from '@/lib/planning';
import { cancellations, schedule } from '@/routes/productions/planning';
import { callSheet, edit } from '@/routes/productions/planning/events';
import { index as clock } from '@/routes/productions/planning/timings';
import type {
    EventStatus,
    EventSummary,
    Fitting,
    OwnCall,
    PlanningMember,
    Signup,
} from '@/types';

export type ShownEvent = EventSummary & {
    status: EventStatus;
    can_edit: boolean;
    can_clock: boolean;
    /** An order for the make-up that this member may see. */
    has_makeup: boolean;
    /** A list for the cleaning up that is shared. */
    has_cleanup: boolean;
    address: string | null;
    contact_name: string | null;
    contact_phone: string | null;
    message: string | null;
    scenes: { id: number; start_time: string; label: string; title: string }[];
    groups: {
        id: number;
        label: string;
        call_time: string;
        note: string | null;
    }[];
    moments: { id: number; time: string; title: string; note: string | null }[];
};

const Row = ({ time, children }: { time: string; children: ReactNode }) => (
    <li className="flex gap-4 py-2">
        <span className="w-12 shrink-0 font-bold">{time}</span>
        <span className="min-w-0">{children}</span>
    </li>
);

export default function ShowEvent({
    event,
    own,
    expected,
    cancelled,
    signup,
    fitting,
    share,
}: {
    event: ShownEvent;
    own: OwnCall | null;
    expected: (PlanningMember & { call_time: string })[];
    cancelled: { id: number; name: string }[];
    signup: Signup | null;
    fitting: Fitting | null;
    /** Text for the group chat, for whoever plans. */
    share: string | null;
}) {
    const production = usePage().props.currentProduction;

    if (!production) {
        return null;
    }

    const { slug } = production;
    const place = { production: slug, event: event.id };
    const isOpen = signup !== null || fitting !== null;
    const evening = [
        ...event.scenes.map((scene) => ({
            key: `scene ${scene.id}`,
            time: scene.start_time,
            title: `${t('event.scene_label', { number: scene.label })} · ${scene.title}`,
            note: null,
        })),
        ...(isOpen ? [] : event.groups).map((group) => ({
            key: `group ${group.id}`,
            time: group.call_time,
            title: group.label,
            note: group.note,
        })),
        ...event.moments.map((moment) => ({
            key: `moment ${moment.id}`,
            ...moment,
        })),
    ].sort((a, b) => a.time.localeCompare(b.time));
    const facts = [
        [t('event.location'), event.location, event.address],
        [
            t('event_page.contact'),
            event.contact_name,
            event.contact_phone && (
                <a
                    key="phone"
                    href={`tel:${event.contact_phone.replace(/[^\d+]/g, '')}`}
                    className="underline underline-offset-4"
                >
                    {event.contact_phone}
                </a>
            ),
        ],
    ] as const;

    return (
        <>
            <Head title={event.label} />
            <PageHeader
                title={event.label}
                subtitle={`${longDayLabel(event.date)}, ${event.start_time} – ${event.end_time}`}
            >
                <div className="flex flex-wrap items-center gap-2">
                    <Pill tone="outline">{t(`event_kind.${event.kind}`)}</Pill>
                    {event.status === 'draft' && (
                        <Pill tone="quiet">{t('event_status.draft')}</Pill>
                    )}
                    <Button variant="outline" asChild>
                        <Link href={schedule(slug)}>
                            {t('planning.schedule')}
                        </Link>
                    </Button>
                    {hasCallSheet(event.kind) && (
                        <Button variant="outline" asChild>
                            <a href={callSheet.url(place)}>
                                {t('event_page.call_sheet')}
                            </a>
                        </Button>
                    )}
                    {event.has_makeup && (
                        <Button variant="outline" asChild>
                            <Link
                                href={makeup.url(slug, {
                                    query: { event: event.id },
                                })}
                            >
                                {t('makeup.order')}
                            </Link>
                        </Button>
                    )}
                    {event.has_cleanup && (
                        <Button variant="outline" asChild>
                            <Link href={cleanup(place)}>
                                {t('cleanup.title')}
                            </Link>
                        </Button>
                    )}
                    {event.can_clock && (
                        <Button variant="outline" asChild>
                            <Link href={clock(place)}>{t('clock.title')}</Link>
                        </Button>
                    )}
                    {share && <ShareButton text={share} />}
                    {event.can_edit && (
                        <Button variant="outline" asChild>
                            <Link
                                href={edit({
                                    production: slug,
                                    event: event.id,
                                })}
                            >
                                {t('common.edit')}
                            </Link>
                        </Button>
                    )}
                </div>
            </PageHeader>

            <div className="grid items-start gap-4 lg:grid-cols-2">
                <div className="grid gap-4">
                    {own && !(signup?.can_withdraw ?? false) && (
                        <section className="grid gap-3 rounded-lg border bg-surface p-4">
                            <h2 className="flex flex-wrap items-center gap-2 text-lg font-bold">
                                {t('event_page.own_time', {
                                    time: own.call_time,
                                })}
                                {own.response === 'cancelled' && (
                                    <Pill tone="negative">
                                        {t('respond.is_cancelled')}
                                    </Pill>
                                )}
                            </h2>
                            {own.part && <p>{own.part}</p>}
                            {own.reason && <p>{own.reason}</p>}
                            <RespondButtons
                                production={slug}
                                event={event}
                                own={own}
                            />
                        </section>
                    )}
                    {signup && (
                        <SignupPanel
                            key={signup.own_part}
                            place={place}
                            signup={signup}
                        />
                    )}
                    {event.message && (
                        <p className="rounded-lg border bg-surface p-4 whitespace-pre-line">
                            {event.message}
                        </p>
                    )}
                    {facts.some(([, ...values]) => values.some(Boolean)) && (
                        <dl className="grid gap-4 rounded-lg border bg-surface p-4 sm:grid-cols-2">
                            {facts.map(
                                ([label, value, extra]) =>
                                    (value || extra) && (
                                        <div key={label}>
                                            <dt className="text-small text-muted">
                                                {label}
                                            </dt>
                                            <dd className="font-semibold">
                                                {value}
                                            </dd>
                                            {extra && <dd>{extra}</dd>}
                                        </div>
                                    ),
                            )}
                        </dl>
                    )}
                    {evening.length > 0 && (
                        <section className="rounded-lg border bg-surface p-4">
                            <h2 className="font-bold">{t('event.moments')}</h2>
                            <ol className="divide-y-1 divide-soft">
                                {evening.map(({ key, time, title, note }) => (
                                    <Row key={key} time={time}>
                                        <span className="font-semibold">
                                            {title}
                                        </span>
                                        {note && (
                                            <span className="block text-muted">
                                                {note}
                                            </span>
                                        )}
                                    </Row>
                                ))}
                            </ol>
                        </section>
                    )}
                </div>

                <div className="grid gap-4">
                    {signup && <Helpers helpers={signup.helpers} />}
                    {fitting && (
                        <FittingSlots place={place} fitting={fitting} />
                    )}
                    {!isOpen && (
                        <section className="rounded-lg border bg-surface p-4">
                            <h2 className="font-bold">
                                {`${t('event_page.expected')} · ${expected.length}`}
                            </h2>
                            <ul className="divide-y-1 divide-soft">
                                {expected.map((member) => (
                                    <Row
                                        key={member.id}
                                        time={member.call_time}
                                    >
                                        <span className="font-semibold">
                                            {member.name}
                                        </span>
                                        <span className="block text-small text-muted">
                                            {partLabel(member)}
                                        </span>
                                    </Row>
                                ))}
                            </ul>
                        </section>
                    )}
                    {cancelled.length > 0 && (
                        <section className="rounded-lg border bg-surface p-4">
                            <h3 className="font-bold">
                                {t('respond.is_cancelled')}
                            </h3>
                            <ul>
                                {cancelled.map(({ id, name }) => (
                                    <li key={id}>
                                        <Link
                                            href={cancellations(slug, {
                                                query: { cancellation: id },
                                            })}
                                            className="inline-flex min-h-11 items-center underline underline-offset-4"
                                        >
                                            {name}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}
                </div>
            </div>
        </>
    );
}
