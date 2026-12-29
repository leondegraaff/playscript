import { region, t } from '@/lib/i18n';
import { move } from '@/lib/scenes';
import type { PlanCharacter, PlanMusic, PlanScene } from '@/types';

/** The core of a scene is a sentence or two. */
export const SUMMARY_LENGTH = 280;

/** A scene with the music after it. Only the first one can be without a scene. */
export type PlanCard<Scene = PlanScene> = {
    scene: Scene | null;
    music: PlanMusic[];
    rows: number[];
};

export function planCards<Scene = PlanScene>(
    rows: { id: number; scene: Scene | null; music: PlanMusic | null }[],
): PlanCard<Scene>[] {
    const cards: PlanCard<Scene>[] = [];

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

/** Who is in a scene. The text decides as soon as there is any. */
export const charactersIn = ({
    planned,
    in_text,
}: Pick<PlanScene, 'planned' | 'in_text'>): number[] => in_text ?? planned;

/**
 * Where the text and the plan are not the same. A scene that nobody planned
 * has nothing to differ from.
 */
export function differences({ planned, in_text }: PlanScene): {
    missing: number[];
    unplanned: number[];
} {
    if (in_text === null || planned.length === 0) {
        return { missing: [], unplanned: [] };
    }

    return {
        missing: planned.filter((id) => !in_text.includes(id)),
        unplanned: in_text.filter((id) => !planned.includes(id)),
    };
}

/** 'Hanna, Bram en Vera', in the order of the cast. */
export const namesOf = (ids: number[], characters: PlanCharacter[]): string =>
    new Intl.ListFormat(region).format(
        characters.filter(({ id }) => ids.includes(id)).map(({ name }) => name),
    );

/** Whole minutes; what takes less is still one. */
export const minutes = (seconds: number): number =>
    Math.max(1, Math.round(seconds / 60));

/** '1 u 05', or '52 min' for less than an hour. */
export function hours(seconds: number): string {
    const total = Math.round(seconds / 60);

    return total < 60
        ? t('scene_plan.count_minutes', { count: total })
        : t('scene_plan.hours', {
              hours: Math.floor(total / 60),
              minutes: String(total % 60).padStart(2, '0'),
          });
}
