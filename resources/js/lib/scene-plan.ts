import { move } from '@/lib/scenes';
import type { PlanMusic, PlanRow, PlanScene } from '@/types';

/** A scene with the music after it. Only the first one can be without a scene. */
export type PlanCard = {
    scene: PlanScene | null;
    music: PlanMusic[];
    rows: number[];
};

export function planCards(rows: PlanRow[]): PlanCard[] {
    const cards: PlanCard[] = [];

    for (const { id, scene, music } of rows) {
        if (scene || cards.length === 0) {
            cards.push({ scene, music: [], rows: [] });
        }

        const card = cards[cards.length - 1];
        card.rows.push(id);

        if (music) {
            card.music.push(music);
        }
    }

    return cards;
}

/** The rows in their new order when a card moves, with its music. */
export const orderAfterMove = (
    cards: PlanCard[],
    from: number,
    to: number,
): number[] => move(cards, from, to).flatMap(({ rows }) => rows);
