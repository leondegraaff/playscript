import { t } from '@/lib/i18n';
import type { RecordingGroup, RecordingLine } from '@/types';

export const MAX_MS = 60_000;

/** An iPhone only makes the second kind, Firefox also the last. */
const formats = ['audio/webm;codecs=opus', 'audio/mp4', 'audio/ogg'];

export const recordingFormat = (
    isSupported: (format: string) => boolean,
): string | undefined => formats.find(isSupported);

/** '0:05' */
export function clock(ms: number): string {
    const seconds = Math.floor(ms / 1000);

    return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
}

/** Between 0 and 1; a soft voice still moves the bars. */
export const levelOf = (samples: ArrayLike<number>): number =>
    Math.min(
        1,
        Math.sqrt(
            Array.from(samples).reduce((sum, value) => sum + value * value, 0) /
                Math.max(1, samples.length),
        ) * 5,
    );

/** Always as many bars: the last ones while recording, all of them after. */
export function bars(levels: number[], count: number, isWhole: boolean) {
    if (!isWhole || levels.length <= count) {
        const last = levels.slice(-count);

        return [...last, ...Array<number>(count - last.length).fill(0)];
    }

    return Array.from({ length: count }, (_, index) =>
        Math.max(
            ...levels.slice(
                Math.floor((index * levels.length) / count),
                Math.floor(((index + 1) * levels.length) / count),
            ),
        ),
    );
}

/** The next line to record after this one, or an earlier one that was skipped. */
export function nextOpen(
    lines: Pick<RecordingLine, 'group'>[],
    current: number,
): number | null {
    const open = lines.flatMap(({ group }, index) =>
        group !== 'done' && index !== current ? [index] : [],
    );

    return open.find((index) => index > current) ?? open[0] ?? null;
}

export const totalOf = (counts: Record<RecordingGroup, number>) =>
    counts.done + counts.todo + counts.again + counts.rejected;

export const linesLabel = (count: number) =>
    count === 1
        ? t('recording.lines_one')
        : t('recording.lines_many', { count });
