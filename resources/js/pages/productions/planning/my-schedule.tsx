import { Link, usePage } from '@inertiajs/react';
import CalendarLink, { connectCalendar } from '@/components/calendar-link';
import Pill from '@/components/pill';
import PlanningPage from '@/components/planning-page';
import RespondButtons from '@/components/respond-buttons';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { t } from '@/lib/i18n';
import { dayLabel, longDayLabel } from '@/lib/planning';
import { show } from '@/routes/productions/planning/events';
import type { EventSummary, OwnCall } from '@/types';

type OwnEvent = EventSummary & OwnCall & { notes: string[] };

/** What happens, after the own time. */
const detail = (event: OwnEvent) =>
    [
        ...(event.part
            ? [event.part]
            : [
                  event.call_time !== event.start_time &&
                      t('my_schedule.starts', { time: event.start_time }),
                  t('my_schedule.until', { time: event.end_time }),
              ]),
        event.location,
        ...event.notes,
    ]
        .filter(Boolean)
        .join(' · ');

export default function MySchedule({
    events,
    open,
    calendar,
}: {
    /** The address of the own feed, if there is one. */
    calendar: string | null;
    events: OwnEvent[];
    /** What still has a place for this member. */
    open: EventSummary[];
}) {
    const production = usePage().props.currentProduction;

    if (!production) {
        return null;
    }

    const { slug, member } = production;
    const next = events.find(({ response }) => response !== 'cancelled');
    const place = (event: EventSummary) =>
        show({ production: slug, event: event.id });

    return (
        <PlanningPage title={t('my_schedule.title')}>
            <h2 className="text-lg font-bold">
                {t('my_schedule.title')}
                <span className="block text-ui font-normal text-muted">
                    {`${member.display_name} · ${
                        events.length === 1
                            ? t('my_schedule.count_one')
                            : t('my_schedule.count_many', {
                                  count: events.length,
                              })
                    }`}
                </span>
            </h2>

            <Dialog
                onOpenChange={(isOpen) => {
                    if (isOpen && calendar === null) {
                        connectCalendar(slug);
                    }
                }}
            >
                <DialogTrigger asChild>
                    <Button variant="outline" className="self-start">
                        {t('calendar.add')}
                    </Button>
                </DialogTrigger>
                <DialogContent aria-describedby={undefined}>
                    <DialogTitle>{t('calendar.add')}</DialogTitle>
                    <CalendarLink production={slug} url={calendar} />
                </DialogContent>
            </Dialog>

            {events.length === 0 && (
                <p className="text-muted">{t('schedule.empty')}</p>
            )}

            <div className="grid max-w-2xl gap-3">
                {next && (
                    <section className="grid gap-3 rounded-lg border border-slate bg-slate p-4 text-on-slate">
                        <Link href={place(next)} className="block">
                            <span className="block text-caption font-semibold tracking-wide uppercase">
                                {`${t('my_schedule.next')} · ${t(`event_kind.${next.kind}`)}`}
                            </span>
                            <span className="block text-lg font-bold">
                                {`${longDayLabel(next.date)}, ${next.call_time}`}
                            </span>
                            <span className="block font-semibold">
                                {next.label}
                            </span>
                            <span className="block">{detail(next)}</span>
                        </Link>
                        <RespondButtons
                            production={slug}
                            event={next}
                            own={next}
                            isOnCard
                        />
                    </section>
                )}
                {events
                    .filter((event) => event !== next)
                    .map((event) => (
                        <Link
                            key={event.id}
                            href={place(event)}
                            className="flex gap-4 rounded-lg border bg-surface p-4 hover:bg-ground"
                        >
                            <span className="w-20 shrink-0 font-bold">
                                {dayLabel(event.date)}
                                <span className="block font-normal text-muted">
                                    {event.call_time}
                                </span>
                            </span>
                            <span className="min-w-0">
                                <span className="flex flex-wrap gap-1">
                                    <Pill tone="outline">
                                        {t(`event_kind.${event.kind}`)}
                                    </Pill>
                                    {event.response !== 'none' && (
                                        <Pill
                                            tone={
                                                event.response === 'coming'
                                                    ? 'positive'
                                                    : 'negative'
                                            }
                                        >
                                            {t(
                                                event.response === 'coming'
                                                    ? 'respond.is_coming'
                                                    : 'respond.is_cancelled',
                                            )}
                                        </Pill>
                                    )}
                                </span>
                                <span className="block font-semibold">
                                    {event.label}
                                </span>
                                <span className="block text-muted">
                                    {detail(event)}
                                </span>
                            </span>
                        </Link>
                    ))}
            </div>

            {open.length > 0 && (
                <section className="grid max-w-2xl gap-3">
                    <h2 className="text-lg font-bold">
                        {t('my_schedule.open')}
                    </h2>
                    {open.map((event) => (
                        <Link
                            key={event.id}
                            href={place(event)}
                            className="flex gap-4 rounded-lg border border-dashed border-line p-4 hover:bg-surface"
                        >
                            <span className="w-20 shrink-0 font-bold">
                                {dayLabel(event.date)}
                                <span className="block font-normal text-muted">
                                    {event.start_time}
                                </span>
                            </span>
                            <span className="min-w-0">
                                <Pill tone="outline">
                                    {t(`event_kind.${event.kind}`)}
                                </Pill>
                                <span className="block font-semibold">
                                    {event.label}
                                </span>
                                {event.location && (
                                    <span className="block text-muted">
                                        {event.location}
                                    </span>
                                )}
                            </span>
                        </Link>
                    ))}
                </section>
            )}
        </PlanningPage>
    );
}
