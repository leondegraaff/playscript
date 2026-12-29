import { ImageOff, Phone } from 'lucide-react';
import Pill from '@/components/pill';
import { t } from '@/lib/i18n';
import { usageLabel } from '@/lib/inventory';
import { dayLabel } from '@/lib/planning';
import { cn } from '@/lib/utils';
import type { InventoryRow, StoragePlace } from '@/types';

/** The photo in a list, or the room for it. The name is beside it. */
export function Thumb({
    src,
    className,
}: {
    src: string | null;
    className?: string;
}) {
    const box = cn('shrink-0 rounded-md border object-cover', className);

    return src ? (
        <img src={src} alt="" loading="lazy" className={box} />
    ) : (
        <span
            aria-hidden="true"
            className={cn(
                'flex items-center justify-center bg-soft text-muted',
                box,
            )}
        >
            <ImageOff className="size-5" />
        </span>
    );
}

/** Free or not, and what is wrong with it. */
export function ItemPills({ item }: { item: InventoryRow }) {
    const { tone, label } = usageLabel(item);

    return (
        <span className="flex flex-wrap gap-1">
            {item.is_removed ? (
                <Pill tone="quiet">{t('inventory.removed')}</Pill>
            ) : (
                <Pill tone={tone}>{label}</Pill>
            )}
            {item.needs_repair && (
                <Pill tone="negative">{t('inventory.repair')}</Pill>
            )}
            {item.return_by && (
                <Pill tone={item.is_overdue ? 'negative' : 'outline'}>
                    {t('inventory.return_before', {
                        day: dayLabel(item.return_by).toLowerCase(),
                    })}
                </Pill>
            )}
        </span>
    );
}

/** The address, and whom to call for the key. */
export function PlaceContact({ place }: { place: StoragePlace }) {
    return (
        <div className="flex flex-col gap-1">
            {place.address && <p className="break-words">{place.address}</p>}
            {place.note && (
                <p className="break-words whitespace-pre-wrap text-muted">
                    {place.note}
                </p>
            )}
            {place.contact_name && (
                <p className="break-words">
                    {place.contact_name}
                    {place.contact_note && (
                        <span className="text-muted">
                            {' · '}
                            {place.contact_note}
                        </span>
                    )}
                </p>
            )}
            {place.contact_phone && <Call number={place.contact_phone} />}
        </div>
    );
}

export function Call({ number }: { number: string }) {
    return (
        <a
            href={`tel:${number.replace(/[^\d+]/g, '')}`}
            className="inline-flex min-h-11 items-center gap-2 self-start font-semibold underline underline-offset-4"
        >
            <Phone className="size-4" aria-hidden="true" />
            {number}
        </a>
    );
}
