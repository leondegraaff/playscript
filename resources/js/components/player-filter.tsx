import { useState } from 'react';
import type { ReactNode } from 'react';
import GroupFilter from '@/components/group-filter';
import { t } from '@/lib/i18n';
import type { AudioPlayer } from '@/types';

/** The players of one group, for whatever is shown of them. */
export default function PlayerFilter<Player extends AudioPlayer>({
    groups,
    players,
    children,
}: {
    groups: { key: string; label: string }[];
    players: Player[];
    children: (players: Player[]) => ReactNode;
}) {
    const [group, setGroup] = useState('everyone');

    return players.length === 0 ? (
        <p className="text-muted">{t('audio.no_players')}</p>
    ) : (
        <>
            <div className="flex flex-wrap gap-2">
                <GroupFilter
                    groups={groups}
                    chosen={group}
                    onChoose={setGroup}
                />
            </div>
            {children(players.filter(({ groups }) => groups.includes(group)))}
        </>
    );
}
