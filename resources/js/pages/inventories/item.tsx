import { Link, useForm, usePage } from '@inertiajs/react';
import { X } from 'lucide-react';
import type { FormEvent } from 'react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import Field from '@/components/field';
import InputError from '@/components/input-error';
import InventoryPage from '@/components/inventory-page';
import { photoWithThumb } from '@/components/photo';
import PhotoChooser from '@/components/photo-chooser';
import Tick from '@/components/tick';
import { Button } from '@/components/ui/button';
import { Input, Select, Textarea } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { itemKinds } from '@/lib/inventory';
import { show } from '@/routes/inventories';
import { store, update } from '@/routes/inventories/items';
import type { InventoryHead, ItemKind, PlaceOption } from '@/types';

type Item = {
    id: number;
    name: string;
    kind: ItemKind;
    quantity: number;
    width: string;
    height: string;
    depth: string;
    size: string | null;
    transport: string | null;
    broken_quantity: number;
    state_note: string | null;
    lender_name: string | null;
    lender_phone: string | null;
    return_by: string | null;
    keywords: string | null;
    note: string | null;
};

type Shot = { photo: File; thumb: File; preview: string };

const MAX_PHOTOS = 6;

/** A new item, or an existing one to change. */
export default function EditItem({
    inventory,
    places,
    item,
    place,
    spot,
}: {
    inventory: InventoryHead;
    places: PlaceOption[];
    item: Item | null;
    place: number | null;
    spot: number | null;
}) {
    const kind = new URLSearchParams(usePage().url.split('?')[1]).get('kind');
    const form = useForm({
        name: item?.name ?? '',
        kind: item?.kind ?? itemKinds.find((each) => each === kind) ?? 'prop',
        quantity: String(item?.quantity ?? 1),
        width: item?.width ?? '',
        height: item?.height ?? '',
        depth: item?.depth ?? '',
        size: item?.size ?? '',
        transport: item?.transport ?? '',
        storage_place_id: place ? String(place) : '',
        storage_spot_id: spot ? String(spot) : '',
        broken_quantity: String(item?.broken_quantity || 1),
        state_note: item?.state_note ?? '',
        lender_name: item?.lender_name ?? '',
        lender_phone: item?.lender_phone ?? '',
        return_by: item?.return_by ?? '',
        keywords: item?.keywords ?? '',
        note: item?.note ?? '',
    });
    const [shots, setShots] = useState<Shot[]>([]);
    const [isBusy, setIsBusy] = useState(false);
    const [isBroken, setIsBroken] = useState(!!item?.broken_quantity);
    const [isBorrowed, setIsBorrowed] = useState(!!item?.lender_name);
    const name = useRef<HTMLInputElement>(null);
    const previews = useRef<string[]>([]);
    const { data, processing } = form;
    const errors = form.errors as Record<string, string | undefined>;
    const spots =
        places.find(({ id }) => String(id) === data.storage_place_id)?.spots ??
        [];
    useEffect(
        () => () => previews.current.forEach((url) => URL.revokeObjectURL(url)),
        [],
    );

    const addPhoto = async (file: File) => {
        setIsBusy(true);

        try {
            const files = await photoWithThumb(file);
            const preview = URL.createObjectURL(files.thumb);
            previews.current.push(preview);
            setShots((all) => [...all, { ...files, preview }]);
        } catch {
            toast.error(t('photo.failed'));
        }

        setIsBusy(false);
    };

    const save = (hasNext: boolean) => {
        form.transform((values) => ({
            ...values,
            ...(!isBorrowed && {
                lender_name: '',
                lender_phone: '',
                return_by: '',
            }),
            ...(!isBroken && { broken_quantity: '0', state_note: '' }),
            ...(isBroken &&
                Number(values.quantity) === 1 && { broken_quantity: '1' }),
            ...(!item && {
                photos: shots.map(({ photo }) => photo),
                thumbs: shots.map(({ thumb }) => thumb),
                has_next: hasNext,
            }),
        }));

        if (item) {
            form.patch(update.url({ inventory: inventory.id, item: item.id }));
        } else {
            form.post(store.url(inventory.id), {
                forceFormData: true,
                preserveState: true,
                onSuccess: () => {
                    // The kind and the place stay: the next one is beside it.
                    form.setData((values) => ({
                        ...values,
                        name: '',
                        quantity: '1',
                        width: '',
                        height: '',
                        depth: '',
                        size: '',
                        transport: '',
                        broken_quantity: '1',
                        state_note: '',
                        lender_name: '',
                        lender_phone: '',
                        return_by: '',
                        keywords: '',
                        note: '',
                    }));
                    setShots([]);
                    setIsBroken(false);
                    setIsBorrowed(false);
                    window.scrollTo(0, 0);
                    name.current?.focus();
                },
            });
        }
    };
    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const button = (event.nativeEvent as SubmitEvent).submitter;
        save(button?.getAttribute('value') === 'next');
    };

    type TextField = Exclude<keyof typeof data, 'kind'>;
    const input = (field: TextField) => ({
        id: field,
        name: field,
        value: data[field],
        onChange: ({
            target,
        }: {
            target: HTMLInputElement | HTMLTextAreaElement;
        }) => form.setData(field, target.value),
    });

    return (
        <InventoryPage
            inventory={inventory}
            title={t(item ? 'inventory.edit' : 'inventory.add')}
        >
            <form
                onSubmit={submit}
                className="grid max-w-2xl gap-5 rounded-lg border bg-surface p-4 md:p-5"
            >
                <h2 className="text-lg font-bold break-words">
                    {item?.name ?? t('inventory.add')}
                </h2>
                {!item && (
                    <div className="flex flex-col gap-2">
                        {shots.length > 0 && (
                            <ul className="flex flex-wrap gap-2">
                                {shots.map((shot, index) => (
                                    <li key={shot.preview} className="relative">
                                        <img
                                            src={shot.preview}
                                            alt={t('inventory.photo_number', {
                                                number: index + 1,
                                            })}
                                            className="size-24 rounded-md border object-cover"
                                        />
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="icon"
                                            className="absolute top-0 right-0"
                                            aria-label={`${t('photo.remove')}: ${index + 1}`}
                                            onClick={() =>
                                                setShots(
                                                    shots.filter(
                                                        (each) => each !== shot,
                                                    ),
                                                )
                                            }
                                        >
                                            <X aria-hidden="true" />
                                        </Button>
                                    </li>
                                ))}
                            </ul>
                        )}
                        {shots.length < MAX_PHOTOS && (
                            <div className="flex flex-wrap gap-2">
                                <PhotoChooser
                                    isBusy={isBusy}
                                    onChoose={(file) => void addPhoto(file)}
                                />
                            </div>
                        )}
                        <InputError
                            message={
                                errors.photos ??
                                Object.entries(errors).find(([key]) =>
                                    /^(photos|thumbs)\./.test(key),
                                )?.[1]
                            }
                        />
                    </div>
                )}
                <Field name="name" label={t('field.name')} error={errors.name}>
                    <Input
                        {...input('name')}
                        ref={name}
                        maxLength={255}
                        required
                    />
                </Field>
                <div className="grid gap-5 sm:grid-cols-2">
                    <Field
                        name="kind"
                        label={t('inventory.kind')}
                        error={errors.kind}
                    >
                        <Select
                            id="kind"
                            name="kind"
                            value={data.kind}
                            onChange={({ target }) =>
                                form.setData('kind', target.value as ItemKind)
                            }
                        >
                            {itemKinds.map((each) => (
                                <option key={each} value={each}>
                                    {t(`inventory.kind.${each}`)}
                                </option>
                            ))}
                        </Select>
                    </Field>
                    <Field
                        name="quantity"
                        label={t('inventory.quantity')}
                        error={errors.quantity}
                    >
                        <Input
                            {...input('quantity')}
                            type="number"
                            min={1}
                            max={10000}
                            required
                        />
                    </Field>
                </div>
                {data.kind === 'clothing' ? (
                    <Field
                        name="size"
                        label={t('inventory.size')}
                        error={errors.size}
                    >
                        <Input {...input('size')} maxLength={50} />
                    </Field>
                ) : (
                    <div className="grid grid-cols-3 gap-3">
                        {(['width', 'height', 'depth'] as const).map((side) => (
                            <Field
                                key={side}
                                name={side}
                                label={t(`inventory.${side}`)}
                                error={errors[side]}
                            >
                                <Input {...input(side)} inputMode="decimal" />
                            </Field>
                        ))}
                    </div>
                )}
                <div className="grid gap-5 sm:grid-cols-2">
                    <Field
                        name="storage_place_id"
                        label={t('inventory.place')}
                        error={errors.storage_place_id}
                    >
                        <Select
                            id="storage_place_id"
                            value={data.storage_place_id}
                            onChange={({ target }) =>
                                form.setData((values) => ({
                                    ...values,
                                    storage_place_id: target.value,
                                    storage_spot_id: '',
                                }))
                            }
                        >
                            <option value="">{t('inventory.no_place')}</option>
                            {places.map(({ id, name }) => (
                                <option key={id} value={id}>
                                    {name}
                                </option>
                            ))}
                        </Select>
                    </Field>
                    {spots.length > 0 && (
                        <Field
                            name="storage_spot_id"
                            label={t('inventory.spot')}
                            error={errors.storage_spot_id}
                        >
                            <Select
                                id="storage_spot_id"
                                value={data.storage_spot_id}
                                onChange={({ target }) =>
                                    form.setData(
                                        'storage_spot_id',
                                        target.value,
                                    )
                                }
                            >
                                <option value="">
                                    {t('inventory.no_spot')}
                                </option>
                                {spots.map(({ id, name }) => (
                                    <option key={id} value={id}>
                                        {name}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                    )}
                </div>
                <Field
                    name="keywords"
                    label={t('inventory.keywords')}
                    error={errors.keywords}
                >
                    <Input
                        {...input('keywords')}
                        maxLength={500}
                        placeholder={t('inventory.keywords_example')}
                    />
                </Field>
                <Field
                    name="transport"
                    label={t('inventory.carry')}
                    error={errors.transport}
                >
                    <Input {...input('transport')} maxLength={255} />
                </Field>
                <div>
                    <Tick
                        name="is_broken"
                        value="1"
                        label={t('inventory.repair')}
                        checked={isBroken}
                        onCheckedChange={(checked) =>
                            setIsBroken(checked === true)
                        }
                    />
                    {isBroken && (
                        <div className="grid gap-4">
                            {Number(data.quantity) > 1 && (
                                <Field
                                    name="broken_quantity"
                                    label={t('inventory.broken_quantity')}
                                    error={errors.broken_quantity}
                                >
                                    <Input
                                        {...input('broken_quantity')}
                                        type="number"
                                        inputMode="numeric"
                                        min={1}
                                        max={Number(data.quantity)}
                                        required
                                        className="w-28"
                                    />
                                </Field>
                            )}

                            <Field
                                name="state_note"
                                label={t('inventory.state_note')}
                                error={errors.state_note}
                            >
                                <Input
                                    {...input('state_note')}
                                    maxLength={255}
                                />
                            </Field>
                        </div>
                    )}
                    <Tick
                        name="borrowed"
                        value="1"
                        label={t('inventory.is_borrowed')}
                        checked={isBorrowed}
                        onCheckedChange={(checked) =>
                            setIsBorrowed(checked === true)
                        }
                    />
                    {isBorrowed && (
                        <div className="grid gap-5 sm:grid-cols-3">
                            <Field
                                name="lender_name"
                                label={t('inventory.lender')}
                                error={errors.lender_name}
                            >
                                <Input
                                    {...input('lender_name')}
                                    maxLength={100}
                                    required
                                />
                            </Field>
                            <Field
                                name="lender_phone"
                                label={t('inventory.phone')}
                                error={errors.lender_phone}
                            >
                                <Input
                                    {...input('lender_phone')}
                                    type="tel"
                                    maxLength={50}
                                />
                            </Field>
                            <Field
                                name="return_by"
                                label={t('inventory.return_by')}
                                error={errors.return_by}
                            >
                                <Input {...input('return_by')} type="date" />
                            </Field>
                        </div>
                    )}
                </div>
                <Field name="note" label={t('work.note')} error={errors.note}>
                    <Textarea {...input('note')} maxLength={2000} />
                </Field>
                <div className="flex flex-wrap gap-2">
                    <Button disabled={processing || isBusy} value="save">
                        {t('common.save')}
                    </Button>
                    {!item && (
                        <Button
                            variant="outline"
                            disabled={processing || isBusy}
                            value="next"
                        >
                            {t('inventory.save_next')}
                        </Button>
                    )}
                    <Button variant="ghost" asChild>
                        <Link
                            href={show(inventory.id, {
                                query: item ? { item: item.id } : {},
                            })}
                        >
                            {t('common.cancel')}
                        </Link>
                    </Button>
                </div>
            </form>
        </InventoryPage>
    );
}
