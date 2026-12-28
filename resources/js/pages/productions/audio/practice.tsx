import AudioPage from '@/components/audio-page';
import PlayerFilter from '@/components/player-filter';
import { formatRecentDay } from '@/lib/dates';
import { t } from '@/lib/i18n';
import type { PractisingPlayer, SceneRef } from '@/types';

export default function AudioPractice({
    revision,
    groups,
    scenes,
    players,
}: {
    revision: number | null;
    groups: { key: string; label: string }[];
    scenes: SceneRef[];
    players: PractisingPlayer[];
}) {
    return (
        <AudioPage
            title={t('audio.practice')}
            subtitle={
                revision === null
                    ? null
                    : t('audio.since', { number: revision })
            }
        >
            <PlayerFilter groups={groups} players={players}>
                {(shown) => {
                    const columns = scenes.filter(({ id }) =>
                        shown.some(({ scene_ids }) => scene_ids.includes(id)),
                    );

                    return (
                        <div className="overflow-x-auto rounded-lg border bg-surface">
                            <table className="w-full border-separate border-spacing-0 text-left">
                                <thead>
                                    <tr className="text-caption text-muted">
                                        <th
                                            scope="col"
                                            className="sticky left-0 z-10 min-w-36 border-b-1 border-soft bg-surface px-4 py-3"
                                        >
                                            {t('audio.player')}
                                        </th>
                                        {columns.map(
                                            ({ id, number, title }) => (
                                                <th
                                                    key={id}
                                                    scope="col"
                                                    title={title}
                                                    className="border-b-1 border-soft px-4 py-3 whitespace-nowrap"
                                                >
                                                    {t('common.scene', {
                                                        number,
                                                    })}
                                                </th>
                                            ),
                                        )}
                                    </tr>
                                </thead>
                                <tbody>
                                    {shown.map((player) => (
                                        <tr key={player.id}>
                                            <th
                                                scope="row"
                                                className="sticky left-0 z-10 border-b-1 border-soft bg-surface px-4 py-2.5 font-semibold"
                                            >
                                                {player.name}
                                                <span className="block text-small font-normal text-muted">
                                                    {player.roles.join(', ')}
                                                </span>
                                            </th>
                                            {columns.map(({ id }) => (
                                                <td
                                                    key={id}
                                                    className="border-b-1 border-soft px-4 py-2.5 whitespace-nowrap"
                                                >
                                                    {player.scene_ids.includes(
                                                        id,
                                                    ) && (
                                                        <Practised
                                                            stat={
                                                                player
                                                                    .practised[
                                                                    id
                                                                ]
                                                            }
                                                        />
                                                    )}
                                                </td>
                                            ))}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    );
                }}
            </PlayerFilter>
        </AudioPage>
    );
}

function Practised({ stat }: { stat?: PractisingPlayer['practised'][string] }) {
    return stat === undefined ? (
        <span className="text-muted">{t('practice.not_yet')}</span>
    ) : (
        <>
            <strong className="font-semibold">
                {t('practice.times', { count: stat.count })}
            </strong>
            <span className="block text-small text-muted">
                {formatRecentDay(stat.last_on)}
            </span>
        </>
    );
}
