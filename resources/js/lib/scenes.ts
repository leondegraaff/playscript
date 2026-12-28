import type { RunningOrderRow, SceneStatus } from '@/types';

export const sceneStatuses: SceneStatus[] = ['sketch', 'written', 'processed'];

/** One more than the highest scene number, for a new scene. */
export function nextSceneNumber(order: RunningOrderRow[]): string {
    const numbers = order.map((row) => parseInt(row.scene?.number ?? '', 10));

    return String(Math.max(0, ...numbers.filter(Number.isFinite)) + 1);
}

/** The list with one entry moved to another place. */
export function move<T>(list: T[], from: number, to: number): T[] {
    const result = [...list];
    result.splice(to, 0, ...result.splice(from, 1));

    return result;
}
