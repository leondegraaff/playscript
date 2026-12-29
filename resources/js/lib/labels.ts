import { t } from '@/lib/i18n';
import type { ItemKind, LabelFormat } from '@/types';

const written = (value: number) => String(value).replace('.', ',');

/** 'Avery groot (63,5 × 38,1 mm)' */
export const formatName = ({ key, name, width, height }: LabelFormat) =>
    `${name ?? t(`label.standard.${key as 'item' | 'tag' | 'owner'}`)} (${written(width)} × ${written(height)} mm)`;

/** What this device used last for such things, or what fits them. */
export function usualFormat(
    formats: LabelFormat[],
    kind: ItemKind | 'spot',
    last: string | null,
): string {
    if (formats.some(({ key }) => key === last)) {
        return last as string;
    }

    return kind === 'clothing' ? 'tag' : kind === 'set' ? 'owner' : 'item';
}

export function printQuery(
    { key, is_roll: isRoll }: LabelFormat,
    counts: Record<string, number>,
    start: number,
): Record<string, string | number> {
    return {
        format: key,
        labels: Object.entries(counts)
            .filter(([, count]) => count > 0)
            .map(([line, count]) => `${line}:${count}`)
            .join(','),
        ...(!isRoll && start > 1 && { start }),
    };
}
