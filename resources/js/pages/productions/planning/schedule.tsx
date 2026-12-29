import { Link, router, usePage } from '@inertiajs/react';
import { MoreHorizontal } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import ConfirmDialog from '@/components/confirm-dialog';
import Pill from '@/components/pill';
import PlanningPage from '@/components/planning-page';
import PublishDialog, { publishEvents } from '@/components/publish-dialog';
import ShareButton, { useShare } from '@/components/share-button';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Select } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import {
    dayLabel,
    eventKinds,
    hasCallSheet,
    today,
    whoLabel,
} from '@/lib/planning';
import { mine } from '@/routes/productions/planning';
import {
    callSheet,
    create,
    destroy,
    edit,
    show,
} from '@/routes/productions/planning/events';
import type { EventRow, GroupOption } from '@/types';

export default function Schedule({
    events,
    groups,
    message,
}: {
    /** What is to come, as text for the group chat. */
    message: string | null;
    events: EventRow[];
    groups: GroupOption[];
}) {
    const production = usePage().props.currentProduction;
    const [kind, setKind] = useState('');
    const [group, setGroup] = useState('');
    const [status, setStatus] = useState('');
    const [withEarlier, setWithEarlier] = useState(false);

    if (!production) {
        return null;
    }

    const { slug, can } = production;
    const now = today();
    const drafts = events.filter(
        ({ status, date, can_edit }) =>
            status === 'draft' && date >= now && can_edit,
    );
    const hasEarlier = events.some(({ date }) => date < now);
    const shown = events.filter(
        (event) =>
            (withEarlier || event.date >= now) &&
            (!kind || event.kind === kind) &&
            (!group || event.group_keys.includes(group)) &&
            (!status || event.status === status),
    );

    return (
        <PlanningPage
            title={t('planning.schedule')}
            subtitle={
                events.length > 0
                    ? t('schedule.count', {
                          count: events.length,
                          published: events.filter(
                              (event) => event.status === 'published',
                          ).length,
                      })
                    : undefined
            }
            actions={
                <>
                    <Button variant="outline" asChild>
                        <Link href={mine(slug)}>{t('my_schedule.title')}</Link>
                    </Button>
                    {message && <ShareButton text={message} />}
                    {drafts.length > 0 && (
                        <PublishDialog production={slug} drafts={drafts} />
                    )}
                    {can.oversee_planning && (
                        <Button asChild>
                            <Link href={create(slug)}>{t('event.new')}</Link>
                        </Button>
                    )}
                </>
            }
        >
            {events.length === 0 ? (
                <p className="text-muted">{t('schedule.empty')}</p>
            ) : (
                <>
                    <div className="flex flex-wrap gap-2">
                        <Select
                            aria-label={t('schedule.kind')}
                            value={kind}
                            className="w-auto"
                            onChange={({ target }) => setKind(target.value)}
                        >
                            <option value="">{t('schedule.all_kinds')}</option>
                            {eventKinds
                                .filter((each) =>
                                    events.some((event) => event.kind === each),
                                )
                                .map((each) => (
                                    <option key={each} value={each}>
                                        {t(`event_kind.${each}`)}
                                    </option>
                                ))}
                        </Select>
                        <Select
                            aria-label={t('schedule.group')}
                            value={group}
                            className="w-auto"
                            onChange={({ target }) => setGroup(target.value)}
                        >
                            <option value="">{t('schedule.all_groups')}</option>
                            {groups.map(({ key, label }) => (
                                <option key={key} value={key}>
                                    {label}
                                </option>
                            ))}
                        </Select>
                        <Select
                            aria-label={t('schedule.status')}
                            value={status}
                            className="w-auto"
                            onChange={({ target }) => setStatus(target.value)}
                        >
                            <option value="">
                                {t('schedule.all_statuses')}
                            </option>
                            {(['draft', 'published'] as const).map((each) => (
                                <option key={each} value={each}>
                                    {t(`event_status.${each}`)}
                                </option>
                            ))}
                        </Select>
                        {hasEarlier && (
                            <Button
                                variant={withEarlier ? 'chosen' : 'outline'}
                                aria-pressed={withEarlier}
                                onClick={() => setWithEarlier(!withEarlier)}
                            >
                                {t('schedule.earlier')}
                            </Button>
                        )}
                    </div>

                    {shown.length === 0 ? (
                        <p className="text-muted">{t('schedule.none_match')}</p>
                    ) : (
                        <ScheduleTable production={slug} events={shown} />
                    )}
                </>
            )}
        </PlanningPage>
    );
}

function ScheduleTable({
    production,
    events,
}: {
    production: string;
    events: EventRow[];
}) {
    return (
        <div className="rounded-lg border bg-surface md:px-3">
            <table className="w-full text-left max-md:block">
                <thead className="max-md:sr-only">
                    <tr className="border-b-1 border-soft text-caption text-muted">
                        {(
                            [
                                'date',
                                'time',
                                'kind',
                                'what',
                                'who',
                                'status',
                            ] as const
                        ).map((column) => (
                            <th key={column} scope="col" className="px-3 py-3">
                                {t(`schedule.${column}`)}
                            </th>
                        ))}
                        <th />
                    </tr>
                </thead>
                <tbody className="divide-y-1 divide-soft max-md:block">
                    {events.map((event) => (
                        <tr
                            key={event.id}
                            className="max-md:relative max-md:flex max-md:flex-wrap max-md:items-center max-md:gap-x-2 max-md:gap-y-1 max-md:py-3 max-md:pr-14 max-md:pl-4 md:[&>td]:px-3 md:[&>td]:py-2"
                        >
                            <td className="font-bold whitespace-nowrap">
                                {dayLabel(event.date)}
                            </td>
                            <td className="text-muted">{event.start_time}</td>
                            <td>
                                <Pill tone="outline">
                                    {t(`event_kind.${event.kind}`)}
                                </Pill>
                            </td>
                            <td className="font-semibold max-md:w-full">
                                <Link
                                    href={show({ production, event: event.id })}
                                    className="inline-flex min-h-11 items-center underline-offset-4 hover:underline"
                                >
                                    {event.label}
                                </Link>
                            </td>
                            <td className="text-muted max-md:w-full">
                                {whoLabel(event)}
                            </td>
                            <td>
                                <span className="flex flex-wrap gap-1">
                                    <Pill
                                        tone={
                                            event.status === 'published'
                                                ? 'positive'
                                                : 'quiet'
                                        }
                                    >
                                        {t(`event_status.${event.status}`)}
                                    </Pill>
                                    {event.cancelled > 0 && (
                                        <Pill tone="negative">
                                            {event.cancelled === 1
                                                ? t('schedule.cancelled_one')
                                                : t('schedule.cancelled_many', {
                                                      count: event.cancelled,
                                                  })}
                                        </Pill>
                                    )}
                                </span>
                            </td>
                            <td className="text-right max-md:absolute max-md:top-2 max-md:right-1">
                                {event.can_edit && (
                                    <RowMenu
                                        production={production}
                                        event={event}
                                    />
                                )}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

function RowMenu({
    production,
    event,
}: {
    production: string;
    event: EventRow;
}) {
    const [isRemoving, setIsRemoving] = useState(false);
    const share = useShare();
    const { message } = event;
    const place = { production, event: event.id };
    const name = `${event.label}, ${dayLabel(event.date)}`;

    return (
        <>
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label={t('schedule.actions', { event: name })}
                    >
                        <MoreHorizontal aria-hidden="true" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    <DropdownMenuItem asChild>
                        <Link href={edit(place)}>{t('common.edit')}</Link>
                    </DropdownMenuItem>
                    {event.status === 'draft' && (
                        <DropdownMenuItem
                            onSelect={() =>
                                publishEvents(production, [event.id])
                            }
                        >
                            {t('event.publish')}
                        </DropdownMenuItem>
                    )}
                    {hasCallSheet(event.kind) && (
                        <DropdownMenuItem asChild>
                            <a href={callSheet.url(place)}>
                                {t('event_page.call_sheet')}
                            </a>
                        </DropdownMenuItem>
                    )}
                    {message && (
                        <DropdownMenuItem onSelect={() => void share(message)}>
                            {t('common.share')}
                        </DropdownMenuItem>
                    )}
                    <DropdownMenuItem onSelect={() => setIsRemoving(true)}>
                        {t('common.remove')}
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
            <ConfirmDialog
                title={t('event.remove_title', { event: name })}
                description={[
                    event.cleanup_jobs > 0 &&
                        t(
                            event.cleanup_jobs === 1
                                ? 'event.remove_cleanup_one'
                                : 'event.remove_cleanup_many',
                            { count: event.cleanup_jobs },
                        ),
                    t('common.irreversible'),
                ]
                    .filter(Boolean)
                    .join(' ')}
                open={isRemoving}
                onOpenChange={setIsRemoving}
                onConfirm={() =>
                    router.delete(destroy(place), {
                        preserveScroll: true,
                        onError: () =>
                            toast.error(t('common.something_went_wrong')),
                    })
                }
            />
        </>
    );
}
