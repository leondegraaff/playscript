import { t } from '@/lib/i18n';
import { dayLabel } from '@/lib/planning';
import type { InventoryRow, InventoryUsage, ItemKind } from '@/types';

export const itemKinds: ItemKind[] = [
    'prop',
    'set',
    'clothing',
    'equipment',
    'other',
];

type Tone = 'positive' | 'quiet' | 'negative' | 'outline';

/** 'Vrij', '8 van 12 vrij' or, when more was chosen than there is, '2 te weinig'. */
export function usageLabel({
    quantity,
    usage: { free },
}: Pick<InventoryRow, 'quantity' | 'usage'>): { tone: Tone; label: string } {
    if (free < 0) {
        return {
            tone: 'negative',
            label: t('inventory.short', { count: -free }),
        };
    }

    if (free === 0) {
        return { tone: 'quiet', label: t('inventory.in_use') };
    }

    return free === quantity
        ? { tone: 'positive', label: t('inventory.free') }
        : {
              tone: 'outline',
              label: t('inventory.free_of', { free, total: quantity }),
          };
}

/** Who has it: 'Jeugdstuk, 6 stuks, tot zo 20 jun'. */
export function usageLines(
    { here, others }: InventoryUsage,
    production?: string,
): string[] {
    return [
        ...(here > 0 && production
            ? [{ name: production, quantity: here, until: null }]
            : []),
        ...others,
    ].map(usageLine);
}

/** 'Voorjaarsstuk, Koffer, 2 stuks' */
export const usageLine = ({
    name,
    subject,
    quantity,
    until,
}: {
    name: string;
    subject?: string | null;
    quantity: number;
    until: string | null;
}) =>
    [
        name,
        subject,
        pieces(quantity),
        until && t('inventory.until', { day: dayLabel(until).toLowerCase() }),
    ]
        .filter(Boolean)
        .join(', ');

export const pieces = (count: number) =>
    count === 1 ? null : t('inventory.pieces', { count });

/** 'Schuur, stelling 1' */
export const whereLabel = ({
    place,
    spot,
}: {
    place: string | null;
    spot: string | null;
}) => [place, spot].filter(Boolean).join(', ') || null;

/** Splits 'prop:12' into what the server asks for. */
export function subjectOf(key: string): {
    subject_type: string | null;
    subject_id: number | null;
} {
    const [type, id] = key.split(':');

    return id
        ? { subject_type: type, subject_id: Number(id) }
        : { subject_type: null, subject_id: null };
}
