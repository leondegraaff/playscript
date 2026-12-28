import { t } from '@/lib/i18n';
import type { MakeupRow } from '@/types';

type Place = Pick<MakeupRow, 'member_id' | 'chair' | 'position'>;

/**
 * Where someone lands who is dropped before or after someone else. The
 * position counts without the one who moves.
 */
export function dropPlace(
    dragged: Place,
    target: Place,
    isAfter: boolean,
): { chair: number; position: number } | null {
    const comesFromAbove =
        dragged.chair === target.chair && dragged.position < target.position;
    const position =
        target.position + (isAfter ? 1 : 0) - (comesFromAbove ? 1 : 0);

    return dragged.member_id === target.member_id ||
        (dragged.chair === target.chair && dragged.position === position)
        ? null
        : { chair: target.chair, position };
}

/** 'Freya is 25 minuten voor aanvang klaar' */
export const tightLabel = ({
    player,
    margin,
    is_later: isLater,
}: Pick<MakeupRow, 'player' | 'margin' | 'is_later'>) =>
    t(
        `makeup.tight_${margin! < 0 ? 'after' : 'before'}${isLater ? '_entrance' : ''}`,
        { name: player, count: Math.abs(margin!) },
    );
