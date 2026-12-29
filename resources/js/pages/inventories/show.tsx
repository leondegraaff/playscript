import { Link, router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import FormDialog from '@/components/form-dialog';
import GroupFilter from '@/components/group-filter';
import InventoryItem from '@/components/inventory-item';
import InventoryLoans from '@/components/inventory-loans';
import InventoryPage from '@/components/inventory-page';
import { ItemPills, Thumb } from '@/components/inventory-parts';
import PlaceFields from '@/components/place-fields';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input, Select } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { itemKinds, pieces, whereLabel } from '@/lib/inventory';
import { cn } from '@/lib/utils';
import { show } from '@/routes/inventories';
import { create, move } from '@/routes/inventories/items';
import { index as labels } from '@/routes/inventories/labels';
import type {
    InventoryDetail,
    InventoryHead,
    InventoryLoan,
    InventoryRow,
    PlaceOption,
} from '@/types';

type Only = 'free' | 'used' | 'lent' | 'repair' | 'borrowed' | 'removed';

type Filters = {
    q: string;
    kind: string | null;
    place: number | null;
    spot: number | null;
    only: Only | null;
    pages: number;
};

const TYPING_MS = 300;

export default function Inventory({
    inventory,
    items,
    total,
    has_items: hasItems,
    filters,
    opened,
    loans,
    places,
}: {
    inventory: InventoryHead;
    items: InventoryRow[];
    total: number;
    has_items: boolean;
    filters: Filters;
    opened: InventoryDetail | null;
    /** Only when the filter asks for what is lent. */
    loans: (InventoryLoan & { item_id: number })[];
    places: PlaceOption[];
}) {
    const [search, setSearch] = useState(filters.q);
    // What is ticked; null when nobody is choosing.
    const [chosen, setChosen] = useState<number[] | null>(null);
    const typing = useRef<number>(undefined);
    useEffect(() => () => window.clearTimeout(typing.current), []);

    const visit = (
        changes: Partial<Filters> & { item?: number },
        replace = true,
    ) => {
        const query = { ...filters, q: search, pages: 1, ...changes };
        router.get(
            show.url(inventory.id),
            Object.fromEntries(
                Object.entries(query).filter(
                    ([key, value]) =>
                        value && !(key === 'pages' && value === 1),
                ),
            ),
            { preserveState: true, preserveScroll: true, replace },
        );
    };
    const open = (item?: number) =>
        visit({ item, pages: filters.pages }, false);
    const spots = places.find(({ id }) => id === filters.place)?.spots ?? [];
    const add = create.url(inventory.id, {
        query: {
            ...(filters.kind && { kind: filters.kind }),
            ...(filters.place && { place: filters.place }),
            ...(filters.spot && { spot: filters.spot }),
        },
    });

    return (
        <InventoryPage
            inventory={inventory}
            title={t('inventory.title')}
            actions={
                <Button asChild>
                    <Link href={add}>{t('inventory.add')}</Link>
                </Button>
            }
        >
            {!hasItems ? (
                <p className="text-muted">{t('inventory.empty')}</p>
            ) : (
                <>
                    <div
                        className={cn(
                            'flex flex-col gap-3',
                            opened && 'max-lg:hidden',
                        )}
                    >
                        <div className="grid grid-cols-2 gap-2 lg:grid-cols-4">
                            <Input
                                type="search"
                                aria-label={t('inventory.search')}
                                placeholder={t('inventory.search')}
                                className="max-lg:col-span-2"
                                value={search}
                                onChange={({ target }) => {
                                    setSearch(target.value);
                                    window.clearTimeout(typing.current);
                                    typing.current = window.setTimeout(
                                        () => visit({ q: target.value }),
                                        TYPING_MS,
                                    );
                                }}
                            />
                            <Select
                                aria-label={t('inventory.place')}
                                value={filters.place ?? ''}
                                onChange={({ target }) =>
                                    visit({
                                        place: Number(target.value) || null,
                                        spot: null,
                                    })
                                }
                            >
                                <option value="">
                                    {t('inventory.all_places')}
                                </option>
                                {places.map(({ id, name }) => (
                                    <option key={id} value={id}>
                                        {name}
                                    </option>
                                ))}
                            </Select>
                            {spots.length > 0 && (
                                <Select
                                    aria-label={t('inventory.spot')}
                                    value={filters.spot ?? ''}
                                    onChange={({ target }) =>
                                        visit({
                                            spot: Number(target.value) || null,
                                        })
                                    }
                                >
                                    <option value="">
                                        {t('inventory.all_spots')}
                                    </option>
                                    {spots.map(({ id, name }) => (
                                        <option key={id} value={id}>
                                            {name}
                                        </option>
                                    ))}
                                </Select>
                            )}
                            <Select
                                aria-label={t('inventory.state')}
                                value={filters.only ?? ''}
                                onChange={({ target }) =>
                                    visit({
                                        only: (target.value as Only) || null,
                                    })
                                }
                            >
                                <option value="">
                                    {t('inventory.only.all')}
                                </option>
                                {(
                                    [
                                        'free',
                                        'used',
                                        'lent',
                                        'repair',
                                        'borrowed',
                                        'removed',
                                    ] as const
                                ).map((only) => (
                                    <option key={only} value={only}>
                                        {t(`inventory.only.${only}`)}
                                    </option>
                                ))}
                            </Select>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <GroupFilter
                                groups={[
                                    { key: '', label: t('work.filter.all') },
                                    ...itemKinds.map((kind) => ({
                                        key: kind,
                                        label: t(`inventory.kind.${kind}`),
                                    })),
                                ]}
                                chosen={filters.kind ?? ''}
                                onChoose={(kind) =>
                                    visit({ kind: kind || null })
                                }
                            />
                            <Button
                                variant={chosen === null ? 'ghost' : 'chosen'}
                                aria-pressed={chosen !== null}
                                onClick={() =>
                                    setChosen(chosen === null ? [] : null)
                                }
                            >
                                {t('inventory.select')}
                            </Button>
                            {chosen !== null && (
                                <Button
                                    variant="ghost"
                                    onClick={() =>
                                        setChosen(items.map(({ id }) => id))
                                    }
                                >
                                    {t('inventory.select_all')}
                                </Button>
                            )}
                            {chosen !== null && chosen.length > 0 && (
                                <Button variant="outline" asChild>
                                    <Link
                                        href={labels(inventory.id, {
                                            query: { items: chosen.join(',') },
                                        })}
                                    >
                                        {t('label.print_for', {
                                            count: chosen.length,
                                        })}
                                    </Link>
                                </Button>
                            )}
                            {places.length > 0 &&
                                chosen !== null &&
                                chosen.length > 0 && (
                                    <MoveDialog
                                        inventory={inventory.id}
                                        items={chosen}
                                        places={places}
                                        onDone={() => setChosen(null)}
                                    />
                                )}
                        </div>
                        <p role="status" className="text-small text-muted">
                            {total === 1
                                ? t('inventory.count_one')
                                : t('inventory.count_many', { count: total })}
                        </p>
                    </div>
                    {loans.length > 0 && !opened && chosen === null && (
                        <InventoryLoans
                            inventory={inventory.id}
                            items={items}
                            loans={loans}
                            onOpen={open}
                        />
                    )}
                    <div
                        className={cn(
                            'grid items-start gap-4',
                            opened && 'lg:grid-cols-2',
                        )}
                    >
                        <div
                            className={cn(
                                'flex min-w-0 flex-col gap-3',
                                opened && 'max-lg:hidden',
                            )}
                        >
                            <ul
                                className={cn(
                                    'grid gap-3 sm:grid-cols-2',
                                    opened
                                        ? 'lg:grid-cols-1'
                                        : 'lg:grid-cols-3',
                                    loans.length > 0 &&
                                        !opened &&
                                        chosen === null &&
                                        'hidden',
                                )}
                            >
                                {items.map((item) => (
                                    <li key={item.id}>
                                        <ItemCard
                                            item={item}
                                            isOpen={item.id === opened?.id}
                                            isChosen={
                                                chosen?.includes(item.id) ??
                                                null
                                            }
                                            onOpen={() => open(item.id)}
                                            onChoose={() =>
                                                setChosen((now) =>
                                                    now?.includes(item.id)
                                                        ? now.filter(
                                                              (id) =>
                                                                  id !==
                                                                  item.id,
                                                          )
                                                        : [
                                                              ...(now ?? []),
                                                              item.id,
                                                          ],
                                                )
                                            }
                                        />
                                    </li>
                                ))}
                            </ul>
                            {items.length < total && (
                                <Button
                                    variant="outline"
                                    className="self-center"
                                    onClick={() =>
                                        visit({
                                            pages: filters.pages + 1,
                                            item: opened?.id,
                                        })
                                    }
                                >
                                    {t('inventory.more')}
                                </Button>
                            )}
                        </div>
                        {opened && (
                            <InventoryItem
                                key={opened.id}
                                inventory={inventory}
                                item={opened}
                                onClose={() => open()}
                            />
                        )}
                    </div>
                </>
            )}
        </InventoryPage>
    );
}

function ItemCard({
    item,
    isOpen,
    isChosen,
    onOpen,
    onChoose,
}: {
    item: InventoryRow;
    isOpen: boolean;
    /** Null when nobody is choosing. */
    isChosen: boolean | null;
    onOpen: () => void;
    onChoose: () => void;
}) {
    return (
        <div
            className={cn(
                'flex h-full items-center rounded-lg border bg-surface',
                (isOpen || isChosen) && 'bg-tint',
            )}
        >
            {isChosen !== null && (
                <label className="flex size-11 shrink-0 items-center justify-center">
                    <Checkbox
                        checked={isChosen}
                        onCheckedChange={onChoose}
                        aria-label={item.name}
                    />
                </label>
            )}
            <button
                type="button"
                aria-pressed={isOpen}
                onClick={onOpen}
                className="flex min-h-22 min-w-0 flex-1 items-center gap-3 rounded-lg p-3 text-left -outline-offset-2"
            >
                <Thumb src={item.photo} className="size-16" />
                <span className="flex min-w-0 flex-1 flex-col gap-1">
                    <span className="font-semibold break-words">
                        {item.name}
                    </span>
                    <span className="text-small break-words text-muted">
                        {[
                            pieces(item.quantity),
                            whereLabel(item) ?? t('inventory.no_place'),
                        ]
                            .filter(Boolean)
                            .join(' · ')}
                    </span>
                    <ItemPills item={item} />
                </span>
            </button>
        </div>
    );
}

function MoveDialog({
    inventory,
    items,
    places,
    onDone,
}: {
    inventory: number;
    items: number[];
    places: PlaceOption[];
    onDone: () => void;
}) {
    return (
        <FormDialog
            title={t('inventory.move')}
            trigger={
                <Button variant="outline">
                    {t('inventory.move_count', { count: items.length })}
                </Button>
            }
            form={move.form(inventory)}
            onSaved={onDone}
            fields={(errors) => (
                <>
                    {items.map((id) => (
                        <input
                            key={id}
                            type="hidden"
                            name="items[]"
                            value={id}
                        />
                    ))}
                    <PlaceFields places={places} errors={errors} required />
                </>
            )}
        />
    );
}
