/** '2:05' */
export const duration = (seconds: number) =>
    `${Math.floor(seconds / 60)}:${String(Math.round(seconds) % 60).padStart(2, '0')}`;

/** Of '2:05', or '125' in seconds. Null when it is neither. */
export function seconds(text: string): number | null {
    const [, minutes, rest] = /^(?:(\d{1,3}):)?(\d+)$/.exec(text.trim()) ?? [];

    if (rest === undefined || (minutes !== undefined && Number(rest) > 59)) {
        return null;
    }

    return Number(minutes ?? 0) * 60 + Number(rest);
}
