import { Link, router } from '@inertiajs/react';
import { ArrowDown, ArrowLeft, ArrowUp, Plus, Trash2 } from 'lucide-react';
import { useRef, useState } from 'react';
import { toast } from 'sonner';
import ConfirmDialog from '@/components/confirm-dialog';
import Field from '@/components/field';
import FormDialog from '@/components/form-dialog';
import InputError from '@/components/input-error';
import InventoryPage from '@/components/inventory-page';
import { ItemPills, PlaceContact, Thumb } from '@/components/inventory-parts';
import { Button } from '@/components/ui/button';
import { Input, Textarea } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { pieces } from '@/lib/inventory';
import { cn } from '@/lib/utils';
import { show, stickers } from '@/routes/inventories';
import * as placeRoutes from '@/routes/inventories/places';
import type { InventoryHead, InventoryRow, StoragePlace } from '@/types';

type Place = StoragePlace & {
    spots: { id: number; name: string }[];
    count: number;
};

type Item = InventoryRow & { spot_id: number | null };

export default function Places({
    inventory,
    places,
    opened,
    items,
}: {
    inventory: InventoryHead;
    places: Place[];
    opened: number | null;
    items: Item[];
}) {
    const place = places.find(({ id }) => id === opened);
    const open = (id?: number) =>
        router.get(
            placeRoutes.index.url(inventory.id),
            id ? { place: id } : {},
            {
                preserveScroll: true,
            },
        );

    return (
        <InventoryPage
            inventory={inventory}
            title={t('inventory.places')}
            actions={
                inventory.is_manager && (
                    <FormDialog
                        title={t('inventory.place_add')}
                        submitLabel={t('common.add')}
                        trigger={<Button>{t('inventory.place_add')}</Button>}
                        form={placeRoutes.store.form(inventory.id)}
                        fields={(errors) => <PlaceForm errors={errors} />}
                    />
                )
            }
        >
            {places.length === 0 ? (
                <p className="text-muted">{t('inventory.places_empty')}</p>
            ) : (
                <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
                    <ul
                        className={cn(
                            'flex flex-col gap-3',
                            place && 'max-lg:hidden',
                        )}
                    >
                        {places.map(({ id, name, address, count }) => (
                            <li key={id}>
                                <button
                                    type="button"
                                    aria-pressed={id === opened}
                                    onClick={() => open(id)}
                                    className={cn(
                                        'flex min-h-16 w-full flex-col rounded-lg border bg-surface p-4 text-left',
                                        id === opened && 'bg-tint',
                                    )}
                                >
                                    <span className="font-semibold break-words">
                                        {name}
                                    </span>
                                    <span className="text-small break-words text-muted">
                                        {[address, countLabel(count)]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </span>
                                </button>
                            </li>
                        ))}
                    </ul>
                    {place && (
                        <section
                            aria-labelledby="place"
                            className="flex min-w-0 flex-col gap-4 rounded-lg border bg-surface p-4 md:p-5"
                        >
                            <Button
                                variant="ghost"
                                className="self-start lg:hidden"
                                onClick={() => open()}
                            >
                                <ArrowLeft aria-hidden="true" />
                                {t('common.back')}
                            </Button>
                            <h2
                                id="place"
                                className="text-lg font-semibold break-words"
                            >
                                {place.name}
                            </h2>
                            <PlaceContact place={place} />
                            <Contents
                                inventory={inventory}
                                place={place}
                                items={items}
                            />
                            <div className="flex flex-wrap gap-2">
                                {place.spots.length > 0 && (
                                    <Button variant="outline" asChild>
                                        <a
                                            href={stickers.url({
                                                inventory: inventory.id,
                                                place: place.id,
                                            })}
                                        >
                                            {t('inventory.stickers')}
                                        </a>
                                    </Button>
                                )}
                                {inventory.is_manager && (
                                    <ManagePlace
                                        inventory={inventory.id}
                                        place={place}
                                    />
                                )}
                            </div>
                        </section>
                    )}
                </div>
            )}
        </InventoryPage>
    );
}

const countLabel = (count: number) =>
    count === 1
        ? t('inventory.count_one')
        : t('inventory.count_many', { count });

function Contents({
    inventory,
    place,
    items,
}: {
    inventory: InventoryHead;
    place: Place;
    items: Item[];
}) {
    const groups = [
        ...place.spots,
        { id: null, name: t('inventory.no_spot') },
    ].map((spot) => ({
        ...spot,
        items: items.filter(({ spot_id }) => spot_id === spot.id),
    }));

    return groups
        .filter(({ id, items }) => id !== null || items.length > 0)
        .map(({ id, name, items }) => (
            <section key={id} className="flex flex-col gap-1">
                <h3 className="font-semibold break-words">{name}</h3>
                {items.length === 0 ? (
                    <p className="text-muted">{t('inventory.spot_empty')}</p>
                ) : (
                    <ul className="divide-y-1 divide-soft">
                        {items.map((item) => (
                            <li key={item.id}>
                                <Link
                                    href={show(inventory.id, {
                                        query: { item: item.id },
                                    })}
                                    className="flex min-h-14 items-center gap-3 py-2 hover:underline"
                                >
                                    <Thumb
                                        src={item.photo}
                                        className="size-12"
                                    />
                                    <span className="flex min-w-0 flex-1 flex-wrap items-center gap-x-3 gap-y-1">
                                        <span className="min-w-0 break-words">
                                            {[item.name, pieces(item.quantity)]
                                                .filter(Boolean)
                                                .join(', ')}
                                        </span>
                                        <ItemPills item={item} />
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </section>
        ));
}

function ManagePlace({
    inventory,
    place,
}: {
    inventory: number;
    place: Place;
}) {
    return (
        <>
            <FormDialog
                title={place.name}
                trigger={<Button variant="outline">{t('common.edit')}</Button>}
                form={placeRoutes.update.form({ inventory, place: place.id })}
                fields={(errors) => <PlaceForm place={place} errors={errors} />}
            />
            {place.count === 0 && (
                <ConfirmDialog
                    title={t('common.remove_name', { name: place.name })}
                    description={t('common.irreversible')}
                    onConfirm={() =>
                        router.delete(
                            placeRoutes.destroy({ inventory, place: place.id }),
                            {
                                onError: (errors) =>
                                    toast.error(Object.values(errors)[0]),
                            },
                        )
                    }
                >
                    <Button variant="ghost">{t('common.remove')}</Button>
                </ConfirmDialog>
            )}
        </>
    );
}

function PlaceForm({
    place,
    errors,
}: {
    place?: Place;
    errors: Record<string, string>;
}) {
    const fields = [
        ['address', t('inventory.address'), 255],
        ['contact_name', t('inventory.contact'), 100],
        ['contact_phone', t('inventory.phone'), 50],
        ['contact_note', t('inventory.contact_note'), 255],
    ] as const;

    return (
        <>
            <Field name="name" label={t('field.name')} error={errors.name}>
                <Input
                    id="name"
                    name="name"
                    maxLength={100}
                    defaultValue={place?.name}
                    required
                />
            </Field>
            {fields.map(([field, label, length]) => (
                <Field
                    key={field}
                    name={field}
                    label={label}
                    error={errors[field]}
                >
                    <Input
                        id={field}
                        name={field}
                        type={field === 'contact_phone' ? 'tel' : 'text'}
                        maxLength={length}
                        defaultValue={place?.[field] ?? ''}
                    />
                </Field>
            ))}
            <Field name="note" label={t('work.note')} error={errors.note}>
                <Textarea
                    id="note"
                    name="note"
                    maxLength={1000}
                    defaultValue={place?.note ?? ''}
                />
            </Field>
            <Spots spots={place?.spots ?? []} errors={errors} />
        </>
    );
}

/** The racks and boxes, in the order in which someone walks past them. */
function Spots({
    spots,
    errors,
}: {
    spots: { id: number; name: string }[];
    errors: Record<string, string>;
}) {
    const [rows, setRows] = useState(() =>
        spots.map(({ id, name }) => ({
            key: id,
            id: id as number | null,
            name,
        })),
    );
    const [removed, setRemoved] = useState<number[]>([]);
    // Below nothing, so that it never is the id of an existing one.
    const next = useRef(-1);
    const move = (index: number, by: number) => {
        const all = [...rows];
        [all[index], all[index + by]] = [all[index + by], all[index]];
        setRows(all);
    };

    return (
        <fieldset className="flex flex-col gap-2">
            <legend className="mb-2 font-semibold">
                {t('inventory.spots')}
            </legend>
            {removed.map((id) => (
                <input key={id} type="hidden" name="removed[]" value={id} />
            ))}
            {rows.map(({ key, id, name }, index) => (
                <div key={key}>
                    <div className="flex items-center gap-1">
                        <input
                            type="hidden"
                            name={`spots[${index}][id]`}
                            value={id ?? ''}
                        />
                        <Input
                            name={`spots[${index}][name]`}
                            aria-label={`${t('inventory.spot')} ${index + 1}`}
                            maxLength={100}
                            defaultValue={name}
                            onChange={({ target }) =>
                                setRows(
                                    rows.map((row) =>
                                        row.key === key
                                            ? { ...row, name: target.value }
                                            : row,
                                    ),
                                )
                            }
                            required
                        />
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            disabled={index === 0}
                            aria-label={`${t('common.move_up')}: ${name}`}
                            onClick={() => move(index, -1)}
                        >
                            <ArrowUp aria-hidden="true" />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            disabled={index === rows.length - 1}
                            aria-label={`${t('common.move_down')}: ${name}`}
                            onClick={() => move(index, 1)}
                        >
                            <ArrowDown aria-hidden="true" />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            aria-label={`${t('common.remove')}: ${name}`}
                            onClick={() => {
                                setRows(rows.filter((row) => row.key !== key));

                                if (id !== null) {
                                    setRemoved([...removed, id]);
                                }
                            }}
                        >
                            <Trash2 aria-hidden="true" />
                        </Button>
                    </div>
                    <InputError message={errors[`spots.${index}.name`]} />
                </div>
            ))}
            <InputError message={errors.spots} />
            <Button
                type="button"
                variant="outline"
                className="self-start"
                onClick={() =>
                    setRows([
                        ...rows,
                        { key: next.current--, id: null, name: '' },
                    ])
                }
            >
                <Plus aria-hidden="true" />
                {t('inventory.spot_add')}
            </Button>
        </fieldset>
    );
}
