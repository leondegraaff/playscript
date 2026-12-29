import { Head, router } from '@inertiajs/react';
import { toast } from 'sonner';
import CalendarLink from '@/components/calendar-link';
import Panel from '@/components/panel';
import PushDevice from '@/components/push-device';
import type { Push } from '@/components/push-device';
import { Switch } from '@/components/ui/switch';
import { t } from '@/lib/i18n';
import { update } from '@/routes/notifications';

type Channel = 'email' | 'push';

type Preference = Record<Channel, boolean> & {
    type:
        | 'schedule_published'
        | 'schedule_changed'
        | 'reminder'
        | 'script_updated'
        | 'comment_reply'
        | 'recording_rejected'
        | 'record_again'
        | 'cancellation'
        | 'makeup_released'
        | 'work_assigned'
        | 'work_due'
        | 'admitted'
        | 'casting_changed'
        | 'cleanup_shared';
};

export default function Notifications({
    channels,
    push,
    preferences,
    calendars,
}: {
    /** Null without keys on the server. */
    push: Push | null;
    channels: Channel[];
    preferences: Preference[];
    calendars: { production: string; name: string; url: string | null }[];
}) {
    return (
        <>
            <Head title={t('notifications.title')} />
            <section className="rounded-lg border bg-surface px-4 py-2">
                <table className="w-full text-left">
                    <thead>
                        <tr className="border-b-1 border-soft text-caption text-muted">
                            <th scope="col" className="py-3">
                                {t('notifications.kind')}
                            </th>
                            {channels.map((channel) => (
                                <th
                                    key={channel}
                                    scope="col"
                                    className="w-16 text-center"
                                >
                                    {t(`notifications.${channel}`)}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody className="divide-y-1 divide-soft">
                        {preferences.map((preference) => {
                            const label = t(`notifications.${preference.type}`);

                            return (
                                <tr key={preference.type}>
                                    <th
                                        scope="row"
                                        className="py-1 font-normal"
                                    >
                                        {label}
                                    </th>
                                    {channels.map((channel) => (
                                        <td
                                            key={channel}
                                            className="text-center"
                                        >
                                            <Switch
                                                label={`${label}, ${t(`notifications.${channel}`)}`}
                                                checked={preference[channel]}
                                                onCheckedChange={(enabled) =>
                                                    router.put(
                                                        update.url(),
                                                        {
                                                            type: preference.type,
                                                            channel,
                                                            enabled,
                                                        },
                                                        {
                                                            preserveScroll: true,
                                                            onError: () =>
                                                                toast.error(
                                                                    t(
                                                                        'common.something_went_wrong',
                                                                    ),
                                                                ),
                                                        },
                                                    )
                                                }
                                            />
                                        </td>
                                    ))}
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </section>
            {push && <PushDevice push={push} />}
            {calendars.map(({ production, name, url }) => (
                <Panel
                    key={production}
                    title={`${t('calendar.title')} · ${name}`}
                >
                    <CalendarLink production={production} url={url} />
                </Panel>
            ))}
        </>
    );
}
