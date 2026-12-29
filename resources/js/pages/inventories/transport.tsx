import { Link, router, usePoll } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import CheckMark from '@/components/check-mark';
import GroupFilter from '@/components/group-filter';
import InventoryPage from '@/components/inventory-page';
import { PlaceContact, Thumb } from '@/components/inventory-parts';
import InventoryReturn from '@/components/inventory-return';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { pieces } from '@/lib/inventory';
import { cn } from '@/lib/utils';
import { adopt } from '@/routes/productions/inventory';
import { collected, returned } from '@/routes/productions/inventory/uses';
import { show as print } from '@/routes/productions/print';
import type { InventoryHead, StoragePlace } from '@/types';

type Line = {
    id: number;
    name: string;
    for: string | null;
    quantity: number;
    measures: string | null;
    transport: string | null;
    spot: string | null;
    photo: string | null;
    is_done: boolean;
};

type Stop = { place: StoragePlace | null; lines: Line[] };

const POLL_MS = 10_000;

// Quick ticks after each other all count.
const visit = {
    async: true,
    preserveScroll: true,
    preserveState: true,
    onError: () => {
        toast.error(t('common.something_went_wrong'));
    },
};

export default function Transport({
    inventory,
    collect,
    return: bringBack,
}: {
    inventory: InventoryHead;
    collect: Stop[];
    return: Stop[];
}) {
    const isAllCollected = collect.every(({ lines }) =>
        lines.every(({ is_done }) => is_done),
    );
    const [part, setPart] = useState<'collect' | 'return'>(
        isAllCollected && bringBack.length > 0 ? 'return' : 'collect',
    );
    usePoll(POLL_MS, {
        only: ['collect', 'return'],
        showProgress: false,
        onNetworkError: () => false,
    });
    const production = inventory.here?.slug;

    if (!production) {
        return null;
    }

    const isBack = part === 'return';
    const stops = isBack ? bringBack : collect;
    const all = stops.flatMap(({ lines }) => lines);
    const tick = ({ id, is_done }: Line) =>
        router.put(
            (isBack ? returned : collected)({ production, inventoryUse: id }),
            { is_done: !is_done },
            visit,
        );

    return (
        <InventoryPage
            inventory={inventory}
            title={t('inventory.transport')}
            actions={
                <>
                    {all.length > 0 && (
                        <Button variant="outline" asChild>
                            <a
                                href={print.url({
                                    production,
                                    document: `inventory-${part}`,
                                })}
                            >
                                {t('inventory.print')}
                            </a>
                        </Button>
                    )}
                    <Button variant="outline" asChild>
                        <Link href={adopt(production)}>
                            {t('inventory.adopt')}
                        </Link>
                    </Button>
                </>
            }
        >
            <div className="flex flex-wrap items-center gap-2">
                <GroupFilter
                    groups={[
                        { key: 'collect', label: t('inventory.collect') },
                        { key: 'return', label: t('inventory.return') },
                    ]}
                    chosen={part}
                    onChoose={(key) => setPart(key as typeof part)}
                />
                {all.length > 0 && (
                    <p role="status" className="text-muted">
                        {t('inventory.done_of', {
                            done: all.filter(({ is_done }) => is_done).length,
                            total: all.length,
                        })}
                    </p>
                )}
            </div>
            {stops.length === 0 && (
                <p className="text-muted">
                    {t(
                        isBack
                            ? 'inventory.return_empty'
                            : 'inventory.collect_empty',
                    )}
                </p>
            )}
            <div className="flex w-full max-w-2xl flex-col gap-4">
                {stops.map(({ place, lines }) => (
                    <section
                        key={place?.id ?? 0}
                        className="flex flex-col gap-3 rounded-lg border bg-surface p-4"
                    >
                        <h2 className="text-lg font-bold break-words">
                            {place?.name ?? t('inventory.no_place')}
                        </h2>
                        {place && <PlaceContact place={place} />}
                        <ul className="divide-y-1 divide-soft">
                            {lines.map((line) => (
                                <TransportLine
                                    key={line.id}
                                    line={line}
                                    onTick={() => tick(line)}
                                    returnUrl={
                                        isBack && !line.is_done
                                            ? returned.url({
                                                  production,
                                                  inventoryUse: line.id,
                                              })
                                            : null
                                    }
                                />
                            ))}
                        </ul>
                    </section>
                ))}
            </div>
        </InventoryPage>
    );
}

function TransportLine({
    line,
    onTick,
    returnUrl,
}: {
    line: Line;
    onTick: () => void;
    /** Where to say that it came back broken. */
    returnUrl: string | null;
}) {
    return (
        <li className="flex flex-wrap items-center gap-x-2 py-1.5">
            <button
                type="button"
                role="checkbox"
                aria-checked={line.is_done}
                onClick={onTick}
                className="flex min-h-14 min-w-0 flex-[1_1_16rem] items-center gap-3 rounded-sm text-left -outline-offset-2"
            >
                <CheckMark isChecked={line.is_done} />
                <Thumb src={line.photo} className="size-14" />
                <span className="min-w-0 break-words">
                    <span
                        className={cn(
                            'block font-semibold',
                            line.is_done && 'text-muted line-through',
                        )}
                    >
                        {[line.name, pieces(line.quantity)]
                            .filter(Boolean)
                            .join(', ')}
                    </span>
                    {[
                        [line.spot, line.measures].filter(Boolean).join(' · '),
                        line.transport,
                        line.for && t('inventory.for_name', { name: line.for }),
                    ]
                        .filter(Boolean)
                        .map((text) => (
                            <span
                                key={text}
                                className="block text-small text-muted"
                            >
                                {text}
                            </span>
                        ))}
                </span>
            </button>
            {returnUrl && (
                <InventoryReturn
                    name={line.name}
                    quantity={line.quantity}
                    isBroken
                    url={returnUrl}
                    trigger={
                        <Button
                            variant="ghost"
                            className="ml-auto"
                            aria-label={`${t('inventory.is_broken')}: ${line.name}`}
                        >
                            {t('inventory.is_broken')}
                        </Button>
                    }
                />
            )}
        </li>
    );
}
